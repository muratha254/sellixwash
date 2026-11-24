<?php

namespace App\Http\Controllers;

use App\Models\LaundryService;
use App\Models\LaundryServiceRate;
use App\Support\LaundryCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LaundryServiceController extends Controller
{
    public function index()
    {
        $this->authorizePermission('products.view');

        $services = LaundryService::query()
            ->with('rates')
            ->orderBy('section')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('laundry.services.index', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-services.index',
            'services' => $services,
            'sections' => LaundryCatalog::SECTIONS,
            'methods' => LaundryCatalog::METHODS,
            'canCreate' => auth()->user()->hasPermission('products.create'),
            'canUpdate' => auth()->user()->hasPermission('products.update'),
        ]));
    }

    public function create()
    {
        $this->authorizePermission('products.create');

        return view('laundry.services.form', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-services.index',
            'service' => new LaundryService([
                'section' => 'washing',
                'pricing_method' => LaundryService::METHOD_KG,
                'price' => 0,
                'is_independent' => true,
                'is_optional' => false,
                'is_active' => true,
            ]),
            'sections' => LaundryCatalog::SECTIONS,
            'methods' => LaundryCatalog::METHODS,
        ]));
    }

    public function store(Request $request)
    {
        $this->authorizePermission('products.create');
        $data = $this->validated($request);
        $rates = $this->rates($request, $data['pricing_method']);

        DB::transaction(function () use ($data, $rates) {
            $service = LaundryService::query()->create($data + [
                'company_id' => auth()->user()->company_id,
                'sort_order' => (int) LaundryService::query()->max('sort_order') + 1,
            ]);
            $this->syncRates($service, $rates);
        });

        return redirect()->route('laundry-services.index')->with('success', 'Service saved.');
    }

    public function edit(LaundryService $service)
    {
        $this->authorizePermission('products.update');
        $service->load('rates');

        return view('laundry.services.form', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'laundry-services.index',
            'service' => $service,
            'sections' => LaundryCatalog::SECTIONS,
            'methods' => LaundryCatalog::METHODS,
        ]));
    }

    public function update(Request $request, LaundryService $service)
    {
        $this->authorizePermission('products.update');
        $data = $this->validated($request);
        $rates = $this->rates($request, $data['pricing_method']);

        DB::transaction(function () use ($service, $data, $rates) {
            $service->update($data);
            $this->syncRates($service, $rates);
        });

        return redirect()->route('laundry-services.index')->with('success', 'Service updated.');
    }

    public function deactivate(LaundryService $service)
    {
        $this->authorizePermission('products.update');
        $service->update(['is_active' => ! $service->is_active]);

        return redirect()->route('laundry-services.index')->with('success', $service->is_active ? 'Service activated.' : 'Service deactivated.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'section' => ['required', Rule::in(array_keys(LaundryCatalog::SECTIONS))],
            'pricing_method' => ['required', Rule::in(array_keys(LaundryCatalog::METHODS))],
            'price' => 'required|numeric|min:0',
            'min_billable_weight' => 'nullable|numeric|min:0',
            'is_independent' => 'nullable|boolean',
            'is_optional' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $data['price'] = round((float) $data['price'], 2);
        $data['min_billable_weight'] = $data['pricing_method'] === LaundryService::METHOD_KG && $data['min_billable_weight'] !== null && $data['min_billable_weight'] !== ''
            ? round((float) $data['min_billable_weight'], 3)
            : null;
        $data['is_independent'] = $request->boolean('is_independent');
        $data['is_optional'] = $request->boolean('is_optional');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * @return array<int, array{name: string, price: float}>
     */
    private function rates(Request $request, string $method): array
    {
        if ($method === LaundryService::METHOD_FIXED) {
            return [];
        }

        $rows = $request->validate([
            'rates' => 'nullable|array',
            'rates.*.name' => 'nullable|string|max:80',
            'rates.*.price' => 'nullable|numeric|min:0',
        ])['rates'] ?? [];

        return collect($rows)
            ->filter(function ($row) {
                return trim((string) ($row['name'] ?? '')) !== '';
            })
            ->map(function ($row) {
                return [
                    'name' => trim($row['name']),
                    'price' => round((float) ($row['price'] ?? 0), 2),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{name: string, price: float}>  $rates
     */
    private function syncRates(LaundryService $service, array $rates): void
    {
        $service->rates()->delete();
        foreach ($rates as $index => $rate) {
            LaundryServiceRate::query()->create([
                'company_id' => $service->company_id,
                'laundry_service_id' => $service->id,
                'name' => $rate['name'],
                'price' => $rate['price'],
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
