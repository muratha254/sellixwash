<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\LaundryPickup;
use App\Models\LaundryService;
use App\Models\Sale;
use App\Models\User;
use App\Services\LaundryOrderService;
use App\Support\LaundryCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaundryPosController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('pos.view');

        $services = LaundryService::query()
            ->with(['rates' => function ($query) {
                $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
            }])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy('section');

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $staff = User::query()
            ->where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $prefill = null;
        $pickupId = null;
        $onlinePickup = null;
        if ($request->filled('pickup')) {
            $pickup = LaundryPickup::query()->find($request->query('pickup'));
            if ($pickup && ! $pickup->sale_id) {
                $prefill = $pickup->customer_id;
                $pickupId = $pickup->id;
                if ($pickup->user_id === null) {
                    $onlinePickup = $pickup;
                }
            }
        } elseif ($request->filled('customer_id')) {
            $prefill = (int) $request->query('customer_id');
        }

        return view('pos.laundry', array_merge($this->screen($services, $customers, $staff), [
            'prefillCustomer' => $prefill,
            'pickupId' => $pickupId,
            'onlinePickup' => $onlinePickup,
        ]));
    }

    public function edit(Sale $sale)
    {
        $this->authorizePermission('pos.operate');
        $this->assertOrder($sale);
        $sale->load('items');

        $services = LaundryService::query()
            ->with(['rates' => function ($query) {
                $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
            }])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $missing = LaundryService::query()
            ->withTrashed()
            ->with('rates')
            ->whereIn('id', $sale->items->pluck('laundry_service_id')->filter()->unique())
            ->whereNotIn('id', $services->pluck('id'))
            ->get();
        $services = $services->concat($missing)->groupBy('section');

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $staff = User::query()
            ->where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pos.laundry', $this->screen($services, $customers, $staff, $sale));
    }

    public function update(Request $request, Sale $sale, LaundryOrderService $orders)
    {
        $this->authorizePermission('pos.operate');
        $this->assertOrder($sale);

        $sale = $orders->revise($sale, $this->validated($request, false));

        return redirect()
            ->route('laundry-orders.index')
            ->with('success', 'Order ' . $sale->number . ' updated.');
    }

    public function store(Request $request, LaundryOrderService $orders)
    {
        $this->authorizePermission('pos.operate');
        $branchId = $this->currentBranchId();
        abort_unless($branchId, 422, 'Select an active branch before saving an order.');

        $data = $this->validated($request, true);

        if (($data['payment_mode'] ?? 'unpaid') !== 'unpaid' && empty($data['payment_method'])) {
            $data['payment_method'] = 'cash';
        }

        $sale = $orders->place($data, $branchId, (int) auth()->id());
        $fromOnline = false;
        if ($request->filled('pickup_id')) {
            $pickup = LaundryPickup::query()->whereKey($request->input('pickup_id'))->whereNull('sale_id')->first();
            if ($pickup) {
                $fromOnline = $pickup->user_id === null;
                $pickup->update([
                    'sale_id' => $sale->id,
                    'status' => LaundryPickup::STATUS_CONVERTED,
                ]);
            }
        }
        session([
            'laundry_pos_notice' => $fromOnline
                ? 'Items received. Order ' . $sale->number . ' billed.'
                : ($sale->wasRecentlyCreated
                    ? 'Order ' . $sale->number . ' saved.'
                    : 'Order ' . $sale->number . ' was already saved.'),
        ]);

        return redirect()->route('laundry-orders.receipt', [
            'sale' => $sale,
            'then' => $fromOnline ? 'online' : 'pos',
        ]);
    }

    public function back(Sale $sale)
    {
        $this->authorizePermission('pos.view');
        $this->assertOrder($sale);

        return redirect()
            ->route('laundry-pos.index')
            ->with('success', session()->pull('laundry_pos_notice', 'Order ' . $sale->number . ' saved.'));
    }

    private function screen($services, $customers, $staff, ?Sale $order = null): array
    {
        $cartLines = [];
        $notes = ['garment_name' => '', 'shelf' => '', 'note' => '', 'instructions' => ''];
        if ($order) {
            $notes = $this->noteFields($order->notes);
            $cartLines = $order->items->map(function ($item) {
                return [
                    'service_id' => $item->laundry_service_id,
                    'rate_id' => $item->laundry_service_rate_id ?: '',
                    'name' => $item->name,
                    'method' => $item->pricing_method,
                    'method_label' => LaundryCatalog::methodLabel((string) $item->pricing_method),
                    'measure' => (float) $item->measure,
                    'unit' => $item->measure_unit,
                    'price' => (float) $item->unit_price,
                    'total' => (float) $item->line_total,
                ];
            })->values();
        }

        return array_merge(fleet_shared_view_data(), [
            'activeMenu' => $order ? 'laundry-orders.index' : 'laundry-pos.index',
            'grouped' => $services,
            'sections' => LaundryCatalog::SECTIONS,
            'customers' => $customers,
            'staff' => $staff,
            'order' => $order,
            'notes' => $notes,
            'cartLines' => $cartLines,
            'methods' => config('sellix.payment_methods', []),
            'canOperate' => auth()->user()->hasPermission('pos.operate'),
            'currencySymbol' => optional(auth()->user()->company)->currency_symbol ?: 'KSh',
        ]);
    }

    private function validated(Request $request, bool $withPayment): array
    {
        $methods = array_keys(config('sellix.payment_methods', ['cash' => 'Cash']));
        $rules = [
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where(function ($query) {
                    $query->where('company_id', auth()->user()->company_id);
                }),
            ],
            'delivery_date' => 'nullable|date',
            'staff_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('company_id', auth()->user()->company_id);
                }),
            ],
            'shelf' => 'nullable|string|max:40',
            'garment_name' => 'nullable|string|max:120',
            'note' => 'nullable|string|max:500',
            'instructions' => 'nullable|string|max:500',
            'discount' => 'nullable|numeric|min:0',
            'lines' => 'required|array|min:1',
            'lines.*.service_id' => 'required|integer',
            'lines.*.rate_id' => 'nullable|integer',
            'lines.*.quantity' => 'nullable|numeric|min:0',
        ];
        if ($withPayment) {
            $rules['client_token'] = 'nullable|string|max:64';
            $rules['payment_mode'] = 'required|in:unpaid,partial,full';
            $rules['payment_amount'] = 'nullable|numeric|min:0';
            $rules['payment_method'] = 'nullable|in:' . implode(',', $methods);
        }

        $data = $request->validate($rules);
        if ($withPayment && ($data['payment_mode'] ?? 'unpaid') !== 'unpaid' && empty($data['payment_method'])) {
            $data['payment_method'] = 'cash';
        }

        return $data;
    }

    /**
     * @return array{garment_name: string, shelf: string, note: string, instructions: string}
     */
    private function noteFields(?string $notes): array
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

    private function assertOrder(Sale $sale): void
    {
        abort_unless($sale->document_type === Sale::TYPE_LAUNDRY_ORDER, 404);
    }
}
