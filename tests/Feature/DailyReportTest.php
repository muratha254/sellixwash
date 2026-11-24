<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class DailyReportTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_daily_report_shows_item_received_sent_and_due(): void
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

        $this->recordLinen($customer, 'received', 5);
        $this->recordLinen($customer, 'sent', 2);

        $this->actingAsAdmin()
            ->get(route('reports.daily', [
                'from' => '2026-11-01',
                'to' => '2026-11-14',
            ]))
            ->assertOk()
            ->assertSee('Daily Report')
            ->assertSee('Item-wise daily status')
            ->assertSee('Due (Pending)')
            ->assertSee('Test Widget')
            ->assertSee('Pending')
            ->assertSee('>5<', false)
            ->assertSee('>2<', false)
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
