<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\LaundryPickup;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaundryPickupController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('pos.view');

        $month = (string) $request->query('month', now()->format('Y-m'));
        if ($month !== 'all' && ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }
        $status = (string) $request->query('status', LaundryPickup::STATUS_PENDING);
        if ($status !== 'all' && ! array_key_exists($status, LaundryPickup::STATUSES)) {
            $status = LaundryPickup::STATUS_PENDING;
        }
        $search = trim((string) $request->query('q', ''));

        $pickups = LaundryPickup::query()
            ->with(['customer', 'branch'])
            ->when($month !== 'all', function ($query) use ($month) {
                $start = Carbon::parse($month . '-01');
                $query->whereDate('pickup_date', '>=', $start->toDateString())
                    ->whereDate('pickup_date', '<=', $start->copy()->endOfMonth()->toDateString());
            })
            ->when($status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('phone', 'like', '%' . $search . '%')
                        ->orWhere('address', 'like', '%' . $search . '%')
                        ->orWhere('notes', 'like', '%' . $search . '%')
                        ->orWhereHas('customer', function ($customer) use ($search) {
                            $customer->where('name', 'like', '%' . $search . '%')
                                ->orWhere('phone', 'like', '%' . $search . '%')
                                ->orWhere('mobile', 'like', '%' . $search . '%')
                                ->orWhere('customer_code', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderBy('pickup_date')
            ->orderBy('id')
            ->get();

        $months = [];
        $cursor = now()->startOfMonth()->subMonths(6);
        for ($i = 0; $i < 12; $i++) {
            $months[$cursor->format('Y-m')] = $cursor->format('F Y');
            $cursor->addMonth();
        }
        if ($month !== 'all' && ! isset($months[$month])) {
            $months[$month] = Carbon::parse($month . '-01')->format('F Y');
        }

        return view('laundry.pickups.index', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-pickups.index',
            'pickups' => $pickups,
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'months' => $months,
            'month' => $month,
            'status' => $status,
            'search' => $search,
            'statuses' => LaundryPickup::STATUSES,
            'kinds' => LaundryPickup::KINDS,
            'canOperate' => auth()->user()->hasPermission('pos.operate'),
        ]));
    }

    public function online(Request $request)
    {
        $this->authorizePermission('pos.view');

        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'waiting', 'received'], true)) {
            $status = 'all';
        }
        $search = trim((string) $request->query('q', ''));

        $orders = LaundryPickup::query()
            ->with(['customer', 'sale.items'])
            ->whereNull('user_id')
            ->where('status', '!=', LaundryPickup::STATUS_CANCELLED)
            ->when($status === 'waiting', function ($query) {
                $query->whereNull('sale_id');
            })
            ->when($status === 'received', function ($query) {
                $query->whereNotNull('sale_id');
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('phone', 'like', '%' . $search . '%')
                        ->orWhere('service_name', 'like', '%' . $search . '%')
                        ->orWhere('address', 'like', '%' . $search . '%')
                        ->orWhereHas('customer', function ($customer) use ($search) {
                            $customer->where('name', 'like', '%' . $search . '%')
                                ->orWhere('phone', 'like', '%' . $search . '%')
                                ->orWhere('mobile', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->appends(['status' => $status, 'q' => $search]);

        return view('laundry.online.index', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-online.index',
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'canOperate' => auth()->user()->hasPermission('pos.operate'),
        ]));
    }

    public function onlineBack(Sale $sale)
    {
        $this->authorizePermission('pos.view');
        abort_unless($sale->document_type === Sale::TYPE_LAUNDRY_ORDER, 404);

        return redirect()
            ->route('laundry-online.index', ['status' => 'received'])
            ->with('success', session()->pull('laundry_pos_notice', 'Items received. Order ' . $sale->number . ' billed.'));
    }

    public function store(Request $request)
    {
        $this->authorizePermission('pos.operate');

        $data = $this->validated($request);
        $data['company_id'] = auth()->user()->company_id;
        $data['branch_id'] = $this->currentBranchId();
        $data['user_id'] = auth()->id();
        $data['status'] = LaundryPickup::STATUS_PENDING;

        $pickup = LaundryPickup::query()->create($data);

        return redirect()->route('laundry-pickups.index', [
            'month' => optional($pickup->pickup_date)->format('Y-m'),
            'status' => $pickup->status,
        ])->with('success', 'Pickup scheduled.');
    }

    public function update(Request $request, LaundryPickup $pickup)
    {
        $this->authorizePermission('pos.operate');

        $data = $this->validated($request, true);
        if ($pickup->status === LaundryPickup::STATUS_CONVERTED) {
            unset($data['status']);
        }
        $pickup->update($data);

        return redirect()->route('laundry-pickups.index', [
            'month' => optional($pickup->pickup_date)->format('Y-m'),
            'status' => $pickup->status,
            'q' => $request->input('q'),
        ])->with('success', 'Pickup updated.');
    }

    public function destroy(Request $request, LaundryPickup $pickup)
    {
        $this->authorizePermission('pos.operate');

        $pickup->delete();

        return redirect()->route('laundry-pickups.index', $request->only(['month', 'status', 'q']))
            ->with('success', 'Pickup deleted.');
    }

    private function validated(Request $request, bool $withStatus = false): array
    {
        $companyId = auth()->user()->company_id;
        $rules = [
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                }),
            ],
            'pickup_date' => 'required|date',
            'kind' => ['required', Rule::in(array_keys(LaundryPickup::KINDS))],
            'phone' => 'nullable|string|max:64',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ];
        if ($withStatus) {
            $rules['status'] = ['required', Rule::in([
                LaundryPickup::STATUS_PENDING,
                LaundryPickup::STATUS_PICKED,
                LaundryPickup::STATUS_DELIVERED,
                LaundryPickup::STATUS_CANCELLED,
            ])];
        }

        $data = $request->validate($rules);
        $data['phone'] = trim((string) ($data['phone'] ?? '')) ?: null;
        $data['address'] = trim((string) ($data['address'] ?? '')) ?: null;
        $data['notes'] = trim((string) ($data['notes'] ?? '')) ?: null;

        return $data;
    }
}
