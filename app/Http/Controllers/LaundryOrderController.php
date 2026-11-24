<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use App\Services\CustomerMessageService;
use App\Services\CustomerPortalService;
use App\Services\LaundryOrderService;
use App\Services\SettingsService;
use App\Support\LaundryCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use PDF;

class LaundryOrderController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('pos.view');

        $status = (string) $request->query('status', '');
        $customer = trim((string) $request->query('customer', ''));
        $from = $this->dateQuery($request->query('from'));
        $to = $this->dateQuery($request->query('to'));
        if (! array_key_exists($status, LaundryCatalog::STATUSES)) {
            $status = '';
        }

        $filtered = Sale::query()
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->when($status !== '', function ($query) use ($status) {
                $query->where(function ($inner) use ($status) {
                    $inner->where('laundry_status', $status);
                    if ($status === 'received') {
                        $inner->orWhereNull('laundry_status');
                    }
                });
            })
            ->when($customer !== '', function ($query) use ($customer) {
                $query->whereHas('customer', function ($inner) use ($customer) {
                    $inner->where('name', 'like', '%' . $customer . '%');
                });
            })
            ->when($from !== '', function ($query) use ($from) {
                $query->whereDate('sale_date', '>=', $from);
            })
            ->when($to !== '', function ($query) use ($to) {
                $query->whereDate('sale_date', '<=', $to);
            });

        $amounts = (clone $filtered)
            ->selectRaw('payment_status, SUM(total) as amount')
            ->groupBy('payment_status')
            ->pluck('amount', 'payment_status');

        $orders = (clone $filtered)
            ->with(['customer', 'cashier', 'payments', 'items'])
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        return view('laundry.orders.index', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-orders.index',
            'orders' => $orders,
            'statuses' => LaundryCatalog::STATUSES,
            'status' => $status,
            'customer' => $customer,
            'from' => $from,
            'to' => $to,
            'paidAmount' => (float) ($amounts[Sale::PAYMENT_PAID] ?? 0),
            'partialAmount' => (float) ($amounts[Sale::PAYMENT_PARTIAL] ?? 0),
            'unpaidAmount' => (float) ($amounts[Sale::PAYMENT_UNPAID] ?? 0),
            'methods' => config('sellix.payment_methods', []),
            'canOperate' => auth()->user()->hasPermission('pos.operate'),
            'currencySymbol' => optional(auth()->user()->company)->currency_symbol ?: 'KSh',
        ]));
    }

    public function board(Request $request)
    {
        $this->authorizePermission('pos.view');

        $periods = [
            'today' => 'Today',
            'tomorrow' => 'Tomorrow',
            'week' => 'This week',
            'all' => 'All dates',
        ];
        $sorts = [
            'delivery' => 'Sort: Delivery date',
            'newest' => 'Sort: Newest',
            'customer' => 'Sort: Customer',
        ];
        $period = array_key_exists((string) $request->query('period'), $periods)
            ? (string) $request->query('period')
            : 'all';
        $sort = array_key_exists((string) $request->query('sort'), $sorts)
            ? (string) $request->query('sort')
            : 'delivery';

        $user = auth()->user();
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $store = (int) $request->query('store', 0);
        if (! $user->canSwitchBranches() || ! $branches->contains('id', $store)) {
            $store = 0;
        }

        $fromDate = $this->dateQuery($request->query('from'));
        $toDate = $this->dateQuery($request->query('to'));
        if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        if ($fromDate !== '' || $toDate !== '') {
            $from = $fromDate !== '' ? $fromDate : null;
            $to = $toDate !== '' ? $toDate : null;
        } else {
            [$from, $to] = $this->boardRange($period);
        }

        $orders = Sale::query()
            ->withoutGlobalScope('branch')
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->where('status', Sale::STATUS_COMPLETED)
            ->when($store > 0, function ($query) use ($store) {
                $query->where('branch_id', $store);
            })
            ->when(! $user->canSwitchBranches() && $user->branch_id, function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id);
            })
            ->when($from !== null || $to !== null, function ($query) use ($from, $to) {
                $query->where(function ($inner) use ($from, $to) {
                    $inner->where(function ($dated) use ($from, $to) {
                        $dated->when($from, function ($query) use ($from) {
                            $query->whereDate('due_date', '>=', $from);
                        })->when($to, function ($query) use ($to) {
                            $query->whereDate('due_date', '<=', $to);
                        });
                    })->orWhere(function ($missing) use ($from, $to) {
                        $missing->whereNull('due_date')
                            ->when($from, function ($query) use ($from) {
                                $query->whereDate('sale_date', '>=', $from);
                            })
                            ->when($to, function ($query) use ($to) {
                                $query->whereDate('sale_date', '<=', $to);
                            });
                    });
                });
            })
            ->with(['customer', 'items'])
            ->limit(300)
            ->get();

        $orders = $this->sortBoard($orders, $sort);
        $columns = $this->boardColumns();
        foreach ($orders as $order) {
            $key = $this->boardColumnKey($order->laundry_status);
            $columns[$key]['orders']->push($order);
        }

        return view('laundry.orders.board', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-orders.board',
            'columns' => $columns,
            'statuses' => LaundryCatalog::STATUSES,
            'branches' => $branches,
            'periods' => $periods,
            'sorts' => $sorts,
            'period' => $period,
            'sort' => $sort,
            'store' => $store,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'canSwitch' => $user->canSwitchBranches(),
            'canOperate' => $user->hasPermission('pos.operate'),
            'currencySymbol' => optional($user->company)->currency_symbol ?: 'KSh',
        ]));
    }

    public function status(Request $request, Sale $sale, CustomerMessageService $messages, CustomerPortalService $portal)
    {
        $this->authorizePermission('pos.operate');
        $this->assertOrder($sale);

        $data = $request->validate([
            'laundry_status' => ['required', Rule::in(array_keys(LaundryCatalog::STATUSES))],
        ]);

        if ($data['laundry_status'] === 'collected' && $sale->remainingBalance() > 0) {
            $symbol = optional(auth()->user()->company)->currency_symbol ?: 'KSh';
            $message = 'This order cannot be collected until it is fully paid. Balance due is ' . $symbol . ' ' . number_format($sale->remainingBalance(), 2) . '.';
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $previous = (string) ($sale->laundry_status ?: '');
        $sale->update(['laundry_status' => $data['laundry_status']]);

        $notice = null;
        if ($data['laundry_status'] === 'ready' && $previous !== 'ready') {
            $notice = $messages->notifyReady($sale);
            $portal->notifyReady($sale);
        }

        $label = LaundryCatalog::statusLabel($data['laundry_status']);
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $data['laundry_status'],
                'label' => $label,
                'notice' => $notice,
            ]);
        }

        $flash = 'Order ' . $sale->number . ' is now ' . $label . '.';
        if ($notice) {
            $flash .= ' ' . $notice;
        }

        return back()->with('success', $flash);
    }

    public function pay(Request $request, Sale $sale, LaundryOrderService $orders)
    {
        $this->authorizePermission('pos.operate');
        $this->assertOrder($sale);

        $methods = array_keys(config('sellix.payment_methods', ['cash' => 'Cash']));
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:' . implode(',', $methods),
            'paid_at' => 'nullable|date',
            'notes' => 'nullable|string|max:255',
        ]);

        $orders->takePayment(
            $sale,
            (float) $data['amount'],
            $data['method'],
            (int) auth()->id(),
            $data['notes'] ?? null,
            $data['paid_at'] ?? null
        );

        return back()->with('success', 'Payment saved on ' . $sale->number . '.');
    }

    public function show(Sale $sale)
    {
        $this->authorizePermission('pos.view');
        $this->assertOrder($sale);
        $sale->load(['customer', 'items', 'payments.user', 'cashier']);

        $customer = $sale->customer;
        $phone = trim((string) (optional($customer)->phone ?: optional($customer)->mobile));
        $details = $this->orderNotes($sale->notes);
        $name = $details['garment_name'] !== '' ? $details['garment_name'] : (optional($customer)->name ?: 'Walk-in');

        return view('laundry.orders.show', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-orders.index',
            'sale' => $sale,
            'details' => $details,
            'displayName' => $name,
            'phone' => $phone,
            'whatsapp' => $this->whatsappDigits($phone),
            'statuses' => LaundryCatalog::STATUSES,
            'statusKey' => $sale->laundry_status ?: 'received',
            'methods' => config('sellix.payment_methods', []),
            'canOperate' => auth()->user()->hasPermission('pos.operate'),
            'currencySymbol' => optional(auth()->user()->company)->currency_symbol ?: 'KSh',
        ]));
    }

    public function tag(Sale $sale)
    {
        $this->authorizePermission('pos.view');
        $this->assertOrder($sale);
        $sale->load(['customer', 'items']);
        $who = $this->labelCustomer($sale);

        return view('laundry.orders.tag', [
            'sale' => $sale,
            'customerName' => $who['name'],
            'clothesName' => $who['clothes'],
            'phone' => $who['phone'],
            'paymentStatus' => (string) $sale->payment_status,
            'paymentLabel' => $who['payment'],
            'stickers' => $this->itemStickers($sale),
        ]);
    }

    public function labelSearch(Request $request)
    {
        $this->authorizePermission('products.view');
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $term = '%' . addcslashes($q, '%_\\') . '%';
        $orders = Sale::query()
            ->with(['customer', 'items'])
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->where('status', '!=', Sale::STATUS_VOIDED)
            ->where(function ($query) use ($term) {
                $query->where('number', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhereHas('customer', function ($customer) use ($term) {
                        $customer->where('name', 'like', $term)
                            ->orWhere('phone', 'like', $term)
                            ->orWhere('mobile', 'like', $term);
                    });
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        return response()->json($orders->map(function (Sale $sale) {
            $who = $this->labelCustomer($sale);

            return [
                'id' => $sale->id,
                'name' => $who['name'] . ' — ' . $sale->number,
                'phone' => $who['phone'],
                'payment' => $who['payment'],
                'qty' => count($this->itemStickers($sale)),
            ];
        }));
    }

    public function previewLabels(Request $request)
    {
        $this->authorizePermission('products.view');
        $payload = $this->orderLabelPayload($request);
        if ($payload === null) {
            return response()->json(['message' => 'Add at least one order.'], 422);
        }

        return view('laundry.orders.partials.label-stickers', $payload);
    }

    public function printLabels(Request $request)
    {
        $this->authorizePermission('products.view');
        $payload = $this->orderLabelPayload($request);
        if ($payload === null) {
            return back()->with('error', 'Add at least one order.');
        }

        return view('laundry.orders.labels-print', array_merge($payload, [
            'autoPrint' => $request->boolean('auto_print'),
        ]));
    }

    public function receipt(Sale $sale, SettingsService $settings)
    {
        $this->authorizePermission('pos.view');
        $this->assertOrder($sale);

        $data = $this->receiptData($sale, $settings, false);
        $then = request('then');
        $data['returnUrl'] = $then === 'pos'
            ? route('laundry-pos.back', $sale)
            : ($then === 'online' ? route('laundry-online.back', $sale) : null);

        return response()
            ->view('laundry.orders.receipt', $data)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function pdf(Sale $sale, SettingsService $settings)
    {
        $this->authorizePermission('pos.view');
        $this->assertOrder($sale);

        $data = $this->receiptData($sale, $settings, true);
        $widthMm = $data['paper'] === '58mm' ? 58 : 80;
        $heightMm = $data['paperHeight'];
        $point = 72 / 25.4;

        $pdf = PDF::loadView('laundry.orders.receipt', $data)
            ->setPaper([0, 0, $widthMm * $point, $heightMm * $point]);

        return $pdf->download($sale->number . '.pdf');
    }

    private function receiptData(Sale $sale, SettingsService $settings, bool $forPdf): array
    {
        $sale->load(['customer', 'cashier', 'items', 'payments', 'branch']);
        $paper = $settings->get((int) $sale->company_id, 'receipt_paper_size', '80mm');
        if (! in_array($paper, ['58mm', '80mm'], true)) {
            $paper = '80mm';
        }

        return array_merge(fleet_company_profile(), [
            'sale' => $sale,
            'paper' => $paper,
            'paperHeight' => $this->receiptHeightMm($sale, $paper),
            'profile' => fleet_company_profile(),
            'receipt' => receipt_print_options((int) $sale->company_id),
            'currencySymbol' => optional(auth()->user()->company)->currency_symbol ?: 'KSh',
            'forPdf' => $forPdf,
        ]);
    }

    private function receiptHeightMm(Sale $sale, string $paper): int
    {
        $perLine = $paper === '58mm' ? 22 : 32;
        $lines = 22;
        foreach ($sale->items as $item) {
            $name = (string) $item->name;
            $lines += 2 + (int) floor(max(0, mb_strlen($name) - 1) / $perLine);
        }
        $notes = trim((string) $sale->notes);
        if ($notes !== '') {
            foreach (preg_split("/\r\n|\r|\n/", $notes) as $line) {
                $lines += max(1, (int) ceil(max(1, mb_strlen($line)) / $perLine));
            }
        }

        return max(160, 48 + ($lines * 7));
    }

    /**
     * @return array<string, array{label: string, orders: Collection}>
     */
    private function boardColumns(): array
    {
        $columns = [];
        foreach ([
            'pending' => ['Pending', 'received'],
            'factory' => ['Factory service', 'washing'],
            'ironing' => ['Ironing & packaging', 'ironing'],
            'ready' => ['Ready To Deliver', 'ready'],
            'delivered' => ['Delivered', 'collected'],
        ] as $key => $column) {
            $columns[$key] = ['label' => $column[0], 'status' => $column[1], 'orders' => collect()];
        }

        return $columns;
    }

    private function boardColumnKey(?string $status): string
    {
        if (in_array($status, ['washing', 'drying'], true)) {
            return 'factory';
        }
        if (in_array($status, ['ironing', 'folding'], true)) {
            return 'ironing';
        }
        if ($status === 'ready') {
            return 'ready';
        }
        if ($status === 'collected') {
            return 'delivered';
        }

        return 'pending';
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function boardRange(string $period): array
    {
        if ($period === 'today') {
            $day = now()->toDateString();

            return [$day, $day];
        }
        if ($period === 'tomorrow') {
            $day = now()->addDay()->toDateString();

            return [$day, $day];
        }
        if ($period === 'week') {
            return [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()];
        }

        return [null, null];
    }

    private function sortBoard(Collection $orders, string $sort): Collection
    {
        if ($sort === 'newest') {
            return $orders->sortByDesc('id')->values();
        }
        if ($sort === 'customer') {
            return $orders->sortBy(function (Sale $sale) {
                return strtolower($sale->customerDisplayName());
            })->values();
        }

        return $orders->sortBy(function (Sale $sale) {
            $due = $sale->due_date ? $sale->due_date->format('Y-m-d') : '9999-12-31';

            return $due . '-' . str_pad((string) $sale->id, 10, '0', STR_PAD_LEFT);
        })->values();
    }

    /**
     * @return array{name: string, clothes: string, phone: string, payment: string}
     */
    private function labelCustomer(Sale $sale): array
    {
        $sale->loadMissing(['customer']);
        $details = $this->orderNotes($sale->notes);
        $customer = $sale->customer;
        $accountName = trim((string) optional($customer)->name);
        $garment = trim((string) $details['garment_name']);
        if ($customer && ! $customer->is_walk_in && $accountName !== '') {
            $customerName = $accountName;
        } elseif ($garment !== '') {
            $customerName = $garment;
        } else {
            $customerName = $accountName !== '' ? $accountName : 'Walk-in';
        }

        return [
            'name' => $customerName,
            'clothes' => $garment !== '' && strcasecmp($garment, $customerName) !== 0 ? $garment : '',
            'phone' => trim((string) (optional($customer)->phone ?: optional($customer)->mobile)),
            'payment' => $sale->paymentStatusLabel(),
        ];
    }

    /**
     * @return array{labels: list<array<string, string>>}|null
     */
    private function orderLabelPayload(Request $request): ?array
    {
        $items = $request->input('items', []);
        if (! is_array($items) || count($items) === 0) {
            return null;
        }

        $quantities = [];
        foreach ($items as $id => $qty) {
            $id = (int) $id;
            $qty = max(1, min(500, (int) $qty));
            if ($id > 0) {
                $quantities[$id] = $qty;
            }
        }
        if ($quantities === []) {
            return null;
        }

        $orders = Sale::query()
            ->with(['customer', 'items'])
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->whereIn('id', array_keys($quantities))
            ->get();
        if ($orders->isEmpty()) {
            return null;
        }

        $labels = [];
        foreach ($orders as $sale) {
            $who = $this->labelCustomer($sale);
            $stickers = $this->itemStickers($sale);
            $copies = $quantities[$sale->id];
            for ($i = 0; $i < $copies; $i++) {
                $sticker = $stickers[$i % count($stickers)];
                $labels[] = [
                    'name' => $who['name'],
                    'phone' => $who['phone'] !== '' ? $who['phone'] : 'No phone',
                    'payment' => $who['payment'],
                    'order' => $sale->number,
                    'item' => $sticker['item'],
                    'piece' => $sticker['piece'],
                ];
            }
        }

        return ['labels' => $labels];
    }

    /**
     * @return list<array{item: string, piece: string}>
     */
    private function itemStickers(Sale $sale): array
    {
        $stickers = [];
        foreach ($sale->items as $item) {
            $copies = 1;
            if ($item->measure_unit === 'pcs') {
                $amount = (float) $item->measure;
                if ($amount <= 0) {
                    $amount = (float) $item->quantity;
                }
                $copies = max(1, min(40, (int) round($amount)));
            }
            $label = trim((string) $item->name);
            if ($label === '') {
                $label = 'Laundry item';
            }
            for ($piece = 1; $piece <= $copies; $piece++) {
                $stickers[] = [
                    'item' => $label,
                    'piece' => $copies > 1 ? $piece . '/' . $copies : '',
                ];
            }
        }

        if ($stickers === []) {
            $stickers[] = ['item' => 'Laundry item', 'piece' => ''];
        }

        return $stickers;
    }

    /**
     * @return array{garment_name: string, shelf: string, note: string, instructions: string}
     */
    private function orderNotes(?string $notes): array
    {
        $fields = ['garment_name' => '', 'shelf' => '', 'note' => '', 'instructions' => ''];
        $map = [
            'Name' => 'garment_name',
            'Shelf' => 'shelf',
            'Note' => 'note',
            'Instructions' => 'instructions',
        ];
        foreach (preg_split("/\r\n|\r|\n/", (string) $notes) as $line) {
            if (preg_match('/^(Name|Shelf|Note|Instructions):\s*(.*)$/', $line, $matches)) {
                $fields[$map[$matches[1]]] = $matches[2];
            }
        }

        return $fields;
    }

    private function whatsappDigits(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '254' . substr($digits, 1);
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    private function dateQuery($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    private function assertOrder(Sale $sale): void
    {
        abort_unless($sale->document_type === Sale::TYPE_LAUNDRY_ORDER, 404);
    }
}
