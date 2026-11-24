<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class TransactionReportTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_transaction_report_lists_filtered_linen(): void
    {
        $customer = Customer::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'MANGOLEAV HOTEL',
            'customer_code' => 'CC0001',
            'is_walk_in' => false,
            'is_active' => true,
        ]);

        $this->recordLinen($customer, 'received', 3);

        $this->actingAsAdmin()
            ->get(route('transactions.report'))
            ->assertOk()
            ->assertSee('Transaction Report')
            ->assertSee('Filter and view all transactions')
            ->assertSee('Please set filter condition. Filter button.')
            ->assertDontSee('Test Widget');

        $this->actingAsAdmin()
            ->get(route('transactions.report', [
                'filtered' => 1,
                'from' => '2026-11-01',
                'to' => '2026-11-14',
                'customer_id' => $customer->id,
                'type' => 'received',
            ]))
            ->assertOk()
            ->assertSee('CC0001')
            ->assertSee('MANGOLEAV HOTEL')
            ->assertSee('Test Widget')
            ->assertSee('Total Received')
            ->assertSee('>3<', false);
    }

    private function recordLinen(Customer $customer, string $type, float $qty): void
    {
        $received = $type === 'received';
        $price = round((float) $this->product->selling_price, 2);
        $total = round($qty * $price, 2);
        $sale = Sale::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->admin->id,
            'customer_id' => $customer->id,
            'document_type' => $received ? Sale::TYPE_LAUNDRY_RECEIVED : Sale::TYPE_LAUNDRY_SENT,
            'number' => 'LT' . $type . random_int(1000, 9999),
            'sale_date' => '2026-11-14',
            'status' => Sale::STATUS_COMPLETED,
            'payment_status' => $received ? Sale::PAYMENT_UNPAID : Sale::PAYMENT_PAID,
            'subtotal' => $total,
            'total' => $total,
            'paid_amount' => $received ? 0 : $total,
            'balance' => $received ? $total : 0,
        ]);
        SaleItem::query()->create([
            'company_id' => $sale->company_id,
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'product_variant_id' => 0,
            'name' => $this->product->name,
            'sku' => $this->product->sku,
            'quantity' => $qty,
            'quantity_base' => $qty,
            'unit_factor' => 1,
            'unit_price' => $price,
            'cost_price' => $this->product->purchase_price ?? 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => $total,
        ]);
    }
}
