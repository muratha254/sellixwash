<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class LaundryCatalog
{
    public const SECTIONS = [
        'washing' => 'Washing Services',
        'ironing' => 'Ironing Services',
        'dry_cleaning' => 'Dry Cleaning',
        'items' => 'Individual Laundry Items',
        'additional' => 'Additional Services',
    ];

    public const METHODS = [
        'per_kg' => 'Per KG',
        'per_item' => 'Per Item',
        'fixed' => 'Fixed Per Order',
    ];

    public const STATUSES = [
        'received' => 'Received',
        'washing' => 'Washing',
        'drying' => 'Drying',
        'ironing' => 'Ironing',
        'folding' => 'Folding',
        'ready' => 'Ready for Collection',
        'collected' => 'Collected',
    ];

    public static function sectionLabel(string $section): string
    {
        return self::SECTIONS[$section] ?? ucfirst($section);
    }

    public static function methodLabel(string $method): string
    {
        return self::METHODS[$method] ?? ucfirst($method);
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? ucfirst($status);
    }

    /**
     * Starter prices the business can edit. Nothing in the POS reads these directly.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function starter(): array
    {
        return [
            ['section' => 'washing', 'name' => 'Normal Washing', 'description' => 'Everyday clothes charged by weight.', 'pricing_method' => 'per_kg', 'price' => 100, 'min_billable_weight' => 1, 'is_optional' => false, 'rates' => []],
            ['section' => 'washing', 'name' => 'Washing and Drying', 'description' => 'Wash and dry by weight.', 'pricing_method' => 'per_kg', 'price' => 150, 'min_billable_weight' => 1, 'is_optional' => false, 'rates' => []],
            ['section' => 'washing', 'name' => 'Washing, Drying and Folding', 'description' => 'Full finish by weight.', 'pricing_method' => 'per_kg', 'price' => 180, 'min_billable_weight' => 1, 'is_optional' => false, 'rates' => []],
            ['section' => 'washing', 'name' => 'Duvet Washing', 'description' => 'Charged per duvet. Pick the size.', 'pricing_method' => 'per_item', 'price' => 300, 'min_billable_weight' => null, 'is_optional' => false, 'rates' => [
                ['name' => 'Single', 'price' => 300],
                ['name' => 'Double', 'price' => 400],
                ['name' => 'King', 'price' => 500],
            ]],
            ['section' => 'ironing', 'name' => 'Ironing', 'description' => 'Ironing on its own or with washing.', 'pricing_method' => 'per_kg', 'price' => 80, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'ironing', 'name' => 'Folding', 'description' => 'Folding charged by weight.', 'pricing_method' => 'per_kg', 'price' => 40, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'dry_cleaning', 'name' => 'Blanket Dry Cleaning', 'description' => 'One blanket.', 'pricing_method' => 'per_item', 'price' => 250, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'dry_cleaning', 'name' => 'Dry Cleaning', 'description' => 'Dry cleaning by weight.', 'pricing_method' => 'per_kg', 'price' => 200, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'items', 'name' => 'Bedsheet', 'description' => 'Charged per bedsheet.', 'pricing_method' => 'per_item', 'price' => 100, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'items', 'name' => 'Curtains', 'description' => 'Price depends on the curtain size.', 'pricing_method' => 'per_item', 'price' => 150, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => [
                ['name' => 'Small', 'price' => 150],
                ['name' => 'Large', 'price' => 250],
            ]],
            ['section' => 'items', 'name' => 'Blanket', 'description' => 'Charged per blanket.', 'pricing_method' => 'per_item', 'price' => 250, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'additional', 'name' => 'Stain Removal', 'description' => 'One charge for the order.', 'pricing_method' => 'fixed', 'price' => 150, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
            ['section' => 'additional', 'name' => 'Express Service', 'description' => 'Same-day handling for the order.', 'pricing_method' => 'fixed', 'price' => 200, 'min_billable_weight' => null, 'is_optional' => true, 'rates' => []],
        ];
    }

    public static function seedCompany(int $companyId): void
    {
        $exists = DB::table('laundry_services')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->exists();
        if ($exists) {
            return;
        }

        $now = now();
        foreach (self::starter() as $index => $row) {
            $serviceId = DB::table('laundry_services')->insertGetId([
                'company_id' => $companyId,
                'section' => $row['section'],
                'name' => $row['name'],
                'description' => $row['description'],
                'pricing_method' => $row['pricing_method'],
                'price' => $row['price'],
                'min_billable_weight' => $row['min_billable_weight'],
                'is_independent' => true,
                'is_optional' => $row['is_optional'],
                'is_active' => true,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($row['rates'] as $rateIndex => $rate) {
                DB::table('laundry_service_rates')->insert([
                    'company_id' => $companyId,
                    'laundry_service_id' => $serviceId,
                    'name' => $rate['name'],
                    'price' => $rate['price'],
                    'sort_order' => $rateIndex + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
