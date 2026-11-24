<?php

namespace App\Http\Controllers;

use App\Models\CustomerNotification;
use App\Models\LaundryPickup;
use App\Models\Sale;
use App\Services\CustomerPortalService;
use App\Support\LaundryCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Milon\Barcode\DNS2D;

class CustomerPortalController extends Controller
{
    public const BOOK_SERVICES = [
        'Dry Cleaning',
        'Ironing',
        'Duvet Cleaning',
        'Shoe Cleaning',
    ];

    public function home(CustomerPortalService $portal)
    {
        $customer = $portal->customer();
        $orders = collect();
        $notices = collect();
        $pickups = collect();
        $unread = 0;
        if ($customer) {
            $pickups = LaundryPickup::query()
                ->withoutGlobalScope('company')
                ->withoutGlobalScope('branch')
                ->with(['sale' => function ($query) {
                    $query->withoutGlobalScope('company')->withoutGlobalScope('branch');
                }])
                ->where('customer_id', $customer->id)
                ->where('status', '!=', LaundryPickup::STATUS_CANCELLED)
                ->orderByDesc('pickup_date')
                ->orderByDesc('id')
                ->limit(12)
                ->get();
            $unread = CustomerNotification::query()
                ->withoutGlobalScope('company')
                ->where('customer_id', $customer->id)
                ->whereNull('read_at')
                ->count();
            $orders = Sale::query()
                ->withoutGlobalScope('company')
                ->withoutGlobalScope('branch')
                ->with(['items' => function ($query) {
                    $query->withoutGlobalScope('company');
                }])
                ->where('company_id', $customer->company_id)
                ->where('customer_id', $customer->id)
                ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
                ->where('status', '!=', Sale::STATUS_VOIDED)
                ->orderByDesc('id')
                ->limit(30)
                ->get();
            $notices = CustomerNotification::query()
                ->withoutGlobalScope('company')
                ->where('customer_id', $customer->id)
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }

        return view('portal.home', [
            'customer' => $customer,
            'orders' => $orders,
            'notices' => $notices,
            'pickups' => $pickups,
            'bookServices' => self::BOOK_SERVICES,
            'unread' => $unread,
            'companyName' => $customer ? (optional($customer->company)->name ?: fleet_system_name()) : fleet_system_name(),
            'currencySymbol' => $customer ? (optional($customer->company)->currency_symbol ?: 'KSh') : 'KSh',
        ]);
    }

    public function book(Request $request, CustomerPortalService $portal)
    {
        $customer = $portal->customer();
        if (! $customer) {
            return redirect()->route('portal.home');
        }

        $data = $request->validate([
            'service_name' => ['required', 'string', Rule::in(self::BOOK_SERVICES)],
            'kind' => ['required', Rule::in([LaundryPickup::KIND_PICKUP, LaundryPickup::KIND_DELIVERY])],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $serviceName = $data['service_name'];

        LaundryPickup::query()->create([
            'company_id' => $customer->company_id,
            'branch_id' => $customer->branch_id,
            'customer_id' => $customer->id,
            'pickup_date' => $data['pickup_date'],
            'kind' => $data['kind'],
            'status' => LaundryPickup::STATUS_PENDING,
            'phone' => $customer->mobile ?: $customer->phone,
            'address' => $data['address'],
            'latitude' => round((float) $data['latitude'], 7),
            'longitude' => round((float) $data['longitude'], 7),
            'service_name' => $serviceName,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ]);

        $label = $data['kind'] === LaundryPickup::KIND_DELIVERY ? 'Delivery' : 'Pickup';

        return redirect()->route('portal.home')->with('success', $label . ' requested for ' . $serviceName . '. The laundry can see your pinned location.');
    }

    public function login(Request $request, CustomerPortalService $portal)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:32',
            'pin' => 'required|digits:4',
        ]);

        $customer = $portal->attempt($data['phone'], $data['pin']);
        if (! $customer) {
            return back()->withInput($request->only('phone'))->with('error', 'That phone number or PIN is not correct.');
        }

        $request->session()->put('portal_customer_id', $customer->id);

        return redirect()->route('portal.home');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('portal_customer_id');

        return redirect()->route('portal.home');
    }

    public function alerts(CustomerPortalService $portal)
    {
        $customer = $portal->customer();
        if (! $customer) {
            return response()->json(['ok' => false], 401);
        }

        $rows = CustomerNotification::query()
            ->withoutGlobalScope('company')
            ->where('customer_id', $customer->id)
            ->whereNull('read_at')
            ->orderBy('id')
            ->get();

        if ($rows->isNotEmpty()) {
            CustomerNotification::query()
                ->withoutGlobalScope('company')
                ->whereIn('id', $rows->pluck('id'))
                ->update(['read_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'alerts' => $rows->map(function (CustomerNotification $notice) {
                return [
                    'title' => $notice->title,
                    'body' => $notice->body,
                ];
            })->values(),
        ]);
    }

    public function qr()
    {
        $this->authorizePermission('customers.view');
        $url = route('portal.home');
        $svg = (new DNS2D())->getBarcodeSVG($url, 'QRCODE', 6, 6, 'black');

        return view('portal.qr', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'customers.portal',
            'url' => $url,
            'qr' => $svg,
        ]));
    }

    public static function steps(): array
    {
        return [
            'received' => 'Received',
            'process' => 'In progress',
            'ready' => 'Ready for delivery',
            'collected' => 'Collected',
        ];
    }

    public static function currentStep(?string $status): string
    {
        $status = $status ?: 'received';
        if (in_array($status, ['washing', 'drying', 'ironing', 'folding'], true)) {
            return 'process';
        }
        if (in_array($status, ['ready', 'collected', 'received'], true)) {
            return $status;
        }

        return 'received';
    }

    public static function statusText(?string $status): string
    {
        return LaundryCatalog::statusLabel($status ?: 'received');
    }
}
