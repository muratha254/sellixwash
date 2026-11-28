<?php

namespace App\Http\Controllers;

use App\Models\Company;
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

    public function home(Request $request, CustomerPortalService $portal)
    {
        $slug = $request->route('company');
        $company = $portal->resolveCompany(is_string($slug) ? $slug : null);
        if (is_string($slug) && $slug !== '' && ! $company) {
            abort(404);
        }
        if ($company) {
            $portal->rememberCompany($company);
        }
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

        $named = $company ?: ($customer ? $customer->company : null);

        return view('portal.home', [
            'customer' => $customer,
            'orders' => $orders,
            'notices' => $notices,
            'pickups' => $pickups,
            'bookServices' => self::BOOK_SERVICES,
            'unread' => $unread,
            'company' => $named,
            'companyName' => $named && $named->name ? $named->name : 'Your laundry',
            'currencySymbol' => $named ? ($named->currency_symbol ?: 'KSh') : 'KSh',
            'portal' => $this->portalUrls($named),
            'portalShared' => $named === null,
            'showRegister' => $request->query('account') === 'new' || old('form') === 'register',
        ]);
    }

    public function book(Request $request, CustomerPortalService $portal)
    {
        $slug = $request->route('company');
        $company = $portal->resolveCompany(is_string($slug) ? $slug : null);
        if ($company) {
            $portal->rememberCompany($company);
        }
        $customer = $portal->customer();
        if (! $customer) {
            return redirect()->to($this->portalUrls($company)['home']);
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

        return redirect()->to($this->portalUrls($customer->company)['home'])->with('success', $label . ' requested for ' . $serviceName . '. The laundry can see your pinned location.');
    }

    public function login(Request $request, CustomerPortalService $portal)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:32',
            'pin' => 'required|digits:4',
        ]);

        $slug = $request->route('company');
        $company = $portal->resolveCompany(is_string($slug) ? $slug : null);
        if (is_string($slug) && $slug !== '' && ! $company) {
            abort(404);
        }
        $customer = $portal->attempt($data['phone'], $data['pin'], $company ? $company->id : null);
        if (! $customer) {
            $message = ! $company && $portal->phoneIsShared($data['phone'])
                ? 'This number is used at more than one laundry. Scan the QR code from your laundry.'
                : 'That phone number or PIN is not correct.';

            return back()->withInput($request->only('phone'))->with('error', $message);
        }

        $portal->rememberCompany($customer->company);
        $request->session()->put('portal_customer_id', $customer->id);

        return redirect()->to($this->portalUrls($customer->company)['home']);
    }

    public function register(Request $request, CustomerPortalService $portal)
    {
        $slug = $request->route('company');
        $company = $portal->resolveCompany(is_string($slug) ? $slug : null);
        if (is_string($slug) && $slug !== '' && ! $company) {
            abort(404);
        }
        if (! $company) {
            return back()->with('error', 'Scan the QR code from your laundry before creating an account.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:32',
            'pin' => 'required|digits:4|confirmed',
        ]);

        $existing = $portal->findByPhone($company->id, $data['phone']);
        if ($existing && $existing->portal_pin) {
            return back()->withInput($request->only('name', 'phone') + ['form' => 'register'])->with('error', 'This number already has an account. Sign in instead.');
        }

        $customer = $portal->openAccount($company, $data['name'], $data['phone'], $data['pin']);
        $portal->rememberCompany($company);
        $request->session()->put('portal_customer_id', $customer->id);

        return redirect()->to($this->portalUrls($company)['home']);
    }

    public function logout(Request $request, CustomerPortalService $portal)
    {
        $company = $portal->resolveCompany(is_string($request->route('company')) ? $request->route('company') : null);
        $request->session()->forget('portal_customer_id');

        return redirect()->to($this->portalUrls($company)['home']);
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
        $company = auth()->user()->company;
        abort_unless($company && $company->slug, 404);
        $url = route('portal.company', ['company' => $company->slug]);
        $svg = (new DNS2D())->getBarcodeSVG($url, 'QRCODE', 6, 6, 'black');

        return view('portal.qr', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'customers.portal',
            'url' => $url,
            'qr' => $svg,
            'companyName' => $company->name,
        ]));
    }

    private function portalUrls(?Company $company): array
    {
        if ($company && $company->slug) {
            return [
                'home' => route('portal.company', ['company' => $company->slug]),
                'login' => route('portal.company.login', ['company' => $company->slug]),
                'register' => route('portal.company.register', ['company' => $company->slug]),
                'book' => route('portal.company.book', ['company' => $company->slug]),
                'logout' => route('portal.company.logout', ['company' => $company->slug]),
                'alerts' => route('portal.company.alerts', ['company' => $company->slug]),
                'manifest' => route('pwa.portal-company-manifest', ['company' => $company->slug]),
            ];
        }

        return [
            'home' => route('portal.home'),
            'login' => route('portal.login'),
            'register' => route('portal.register'),
            'book' => route('portal.book'),
            'logout' => route('portal.logout'),
            'alerts' => route('portal.alerts'),
            'manifest' => route('pwa.portal-manifest'),
        ];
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
