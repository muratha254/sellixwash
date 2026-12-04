<?php

namespace Tests\Feature;

use App\Models\LaundryService;
use App\Models\LaundryServiceRate;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class LaundryPosTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_admin_can_configure_a_service_and_the_pos_lists_sections(): void
    {
        $this->actingAsAdmin()
            ->post(route('laundry-services.store'), [
                'name' => 'Curtain Wash',
                'description' => 'By size',
                'section' => 'items',
                'pricing_method' => 'per_item',
                'price' => 100,
                'is_independent' => 1,
                'is_optional' => 1,
                'is_active' => 1,
                'rates' => [
                    ['name' => 'Small', 'price' => 120],
                    ['name' => 'Large', 'price' => 240],
                ],
            ])
            ->assertRedirect(route('laundry-services.index'));

        $this->actingAsAdmin()
            ->get(route('laundry-services.index'))
            ->assertOk()
            ->assertSee('Curtain Wash')
            ->assertSee('Large')
            ->assertSee('Individual Laundry Items');

        $this->actingAsAdmin()
            ->get(route('laundry-pos.index'))
            ->assertOk()
            ->assertSee('Individual Laundry Items')
            ->assertSee('Curtain Wash')
            ->assertSee('Per Item')
            ->assertSee('KSh 120.00 to 240.00');

        $service = LaundryService::query()->where('name', 'Curtain Wash')->first();
        $this->actingAsAdmin()
            ->post(route('laundry-services.deactivate', $service))
            ->assertRedirect(route('laundry-services.index'));

        $this->actingAsAdmin()
            ->get(route('laundry-pos.index'))
            ->assertOk()
            ->assertDontSee('Curtain Wash');
    }

    public function test_mixed_order_uses_configured_prices_and_keeps_the_snapshot(): void
    {
        $catalog = $this->catalog();

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), $this->orderPayload($catalog, 'order-1710'))
            ->assertRedirect();

        $sale = Sale::query()->where('client_token', 'order-1710')->first();
        $this->assertNotNull($sale);
        $this->assertSame(Sale::TYPE_LAUNDRY_ORDER, $sale->document_type);
        $this->assertSame('received', $sale->laundry_status);
        $this->assertSame(1710.0, (float) $sale->total);
        $this->assertSame(1710.0, (float) $sale->balance);
        $this->assertSame(Sale::PAYMENT_UNPAID, $sale->payment_status);
        $this->assertSame('2026-11-20', $sale->due_date->toDateString());
        $this->assertStringContainsString('Shelf: A4', $sale->notes);

        $this->assertSame(500.0, (float) SaleItem::query()->where('name', 'Normal Washing')->value('line_total'));
        $this->assertSame(800.0, (float) SaleItem::query()->where('name', 'Duvet Washing - Double')->value('line_total'));
        $this->assertSame(160.0, (float) SaleItem::query()->where('name', 'Ironing')->value('line_total'));
        $this->assertSame(250.0, (float) SaleItem::query()->where('name', 'Blanket Dry Cleaning')->value('line_total'));
        $this->assertSame('kg', SaleItem::query()->where('name', 'Normal Washing')->value('measure_unit'));
        $this->assertSame('pcs', SaleItem::query()->where('name', 'Duvet Washing - Double')->value('measure_unit'));

        $catalog['wash']->update(['price' => 999]);

        $this->actingAsAdmin()
            ->get(route('laundry-orders.receipt', $sale))
            ->assertOk()
            ->assertSee($sale->number)
            ->assertSee('Laundry receipt')
            ->assertSee('Collect')
            ->assertSee('Normal Washing')
            ->assertSee('5 KG')
            ->assertDontSee('Weight / Qty')
            ->assertSee('Duvet Washing - Double')
            ->assertSee('2 pcs')
            ->assertSee('Ironing')
            ->assertSee('2 KG')
            ->assertSee('Blanket Dry Cleaning')
            ->assertSee('KSh 1,710.00')
            ->assertSee('Unpaid')
            ->assertDontSee('999');

        $pdf = $this->actingAsAdmin()
            ->get(route('laundry-orders.receipt.pdf', $sale))
            ->assertOk()
            ->getContent();
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdf, $pages);
        $this->assertCount(1, $pages[0]);

        $this->actingAsAdmin()
            ->get(route('reports.services', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('KSh 1,300.00')
            ->assertSee('KSh 160.00')
            ->assertSee('KSh 250.00')
            ->assertSee('KSh 1,710.00');

        $this->assertSame(100.0, (float) SaleItem::query()->where('sale_id', $sale->id)->where('name', 'Normal Washing')->value('unit_price'));
    }

    public function test_partial_payment_can_be_completed_at_collection(): void
    {
        $catalog = $this->catalog();
        $payload = $this->orderPayload($catalog, 'order-part');
        $payload['payment_mode'] = 'partial';
        $payload['payment_amount'] = 500;
        $payload['payment_method'] = 'cash';

        $this->actingAsAdmin()->post(route('laundry-pos.store'), $payload)->assertRedirect();

        $sale = Sale::query()->where('client_token', 'order-part')->first();
        $this->assertSame(500.0, (float) $sale->paid_amount);
        $this->assertSame(1210.0, (float) $sale->balance);
        $this->assertSame(Sale::PAYMENT_PARTIAL, $sale->payment_status);

        $this->actingAsAdmin()
            ->post(route('laundry-orders.pay', $sale), ['amount' => 1210, 'method' => 'mpesa'])
            ->assertRedirect();

        $sale->refresh();
        $this->assertSame(1710.0, (float) $sale->paid_amount);
        $this->assertSame(0.0, (float) $sale->balance);
        $this->assertSame(Sale::PAYMENT_PAID, $sale->payment_status);
        $this->assertSame(2, Payment::query()->where('payable_id', $sale->id)->count());
        $this->assertSame('mpesa', Payment::query()->where('payable_id', $sale->id)->orderByDesc('id')->value('method'));
    }

    public function test_ironing_only_order_can_be_collected_without_washing(): void
    {
        $catalog = $this->catalog();

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), [
                'client_token' => 'iron-only',
                'customer_id' => $this->customer->id,
                'delivery_date' => '2026-11-18',
                'payment_mode' => 'full',
                'payment_method' => 'cash',
                'lines' => [
                    ['service_id' => $catalog['iron']->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::query()->where('client_token', 'iron-only')->first();
        $this->assertSame(160.0, (float) $sale->total);
        $this->assertSame(Sale::PAYMENT_PAID, $sale->payment_status);
        $this->assertSame(0, SaleItem::query()->where('sale_id', $sale->id)->where('service_section', 'washing')->count());

        $this->actingAsAdmin()
            ->get(route('laundry-orders.index'))
            ->assertOk()
            ->assertSee('Order No')
            ->assertSee('Action')
            ->assertSee('Partially paid')
            ->assertSee('Unpaid')
            ->assertSee('KSh 160.00')
            ->assertSee($sale->number)
            ->assertSee('Received');

        $this->actingAsAdmin()
            ->post(route('laundry-orders.status', $sale), ['laundry_status' => 'collected'])
            ->assertRedirect();

        $this->assertSame('collected', $sale->fresh()->laundry_status);

        $this->actingAsAdmin()
            ->get(route('laundry-orders.index', ['status' => 'collected', 'customer' => 'Walk-in']))
            ->assertOk()
            ->assertSee($sale->number)
            ->assertSee('Customer name');

        $this->actingAsAdmin()
            ->get(route('laundry-orders.index', ['status' => 'washing', 'customer' => 'Walk-in']))
            ->assertOk()
            ->assertDontSee($sale->number);

        $this->actingAsAdmin()
            ->get(route('laundry-orders.index', ['from' => '2099-01-01', 'to' => '2099-01-02']))
            ->assertOk()
            ->assertDontSee('KSh 160.00')
            ->assertDontSee($sale->number);
    }

    public function test_unpaid_and_partial_orders_cannot_be_collected(): void
    {
        $catalog = $this->catalog();

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), $this->orderPayload($catalog, 'order-hold'))
            ->assertRedirect();

        $sale = Sale::query()->where('client_token', 'order-hold')->first();
        $this->assertSame(1710.0, (float) $sale->balance);

        $this->actingAsAdmin()
            ->from(route('laundry-orders.show', $sale))
            ->post(route('laundry-orders.status', $sale), ['laundry_status' => 'collected'])
            ->assertRedirect(route('laundry-orders.show', $sale))
            ->assertSessionHas('error');

        $this->assertSame('received', $sale->fresh()->laundry_status);

        $this->actingAsAdmin()
            ->postJson(route('laundry-orders.status', $sale), ['laundry_status' => 'collected'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->actingAsAdmin()
            ->post(route('laundry-orders.pay', $sale), ['amount' => 500, 'method' => 'cash'])
            ->assertRedirect();

        $this->actingAsAdmin()
            ->post(route('laundry-orders.status', $sale), ['laundry_status' => 'collected'])
            ->assertSessionHas('error');

        $this->assertSame('received', $sale->fresh()->laundry_status);

        $this->actingAsAdmin()
            ->post(route('laundry-orders.pay', $sale), ['amount' => 1210, 'method' => 'cash'])
            ->assertRedirect();

        $this->actingAsAdmin()
            ->post(route('laundry-orders.status', $sale), ['laundry_status' => 'collected'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('collected', $sale->fresh()->laundry_status);
    }

    public function test_sizes_minimum_weight_and_duplicate_submission(): void
    {
        $catalog = $this->catalog();

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), [
                'client_token' => 'sizes',
                'customer_id' => $this->customer->id,
                'payment_mode' => 'unpaid',
                'lines' => [
                    ['service_id' => $catalog['duvet']->id, 'rate_id' => $catalog['rates']['Single']->id, 'quantity' => 1],
                    ['service_id' => $catalog['duvet']->id, 'rate_id' => $catalog['rates']['King']->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::query()->where('client_token', 'sizes')->first();
        $this->assertSame(800.0, (float) $sale->total);
        $this->assertSame(300.0, (float) SaleItem::query()->where('name', 'Duvet Washing - Single')->value('unit_price'));
        $this->assertSame(500.0, (float) SaleItem::query()->where('name', 'Duvet Washing - King')->value('unit_price'));

        $catalog['wash']->update(['min_billable_weight' => 2]);
        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), [
                'client_token' => 'min-weight',
                'customer_id' => $this->customer->id,
                'payment_mode' => 'unpaid',
                'lines' => [
                    ['service_id' => $catalog['wash']->id, 'quantity' => 1.5],
                ],
            ])
            ->assertRedirect();

        $light = SaleItem::query()->where('sale_id', Sale::query()->where('client_token', 'min-weight')->value('id'))->first();
        $this->assertSame(2.0, (float) $light->measure);
        $this->assertSame(200.0, (float) $light->line_total);

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), [
                'client_token' => 'sizes',
                'customer_id' => $this->customer->id,
                'payment_mode' => 'unpaid',
                'lines' => [
                    ['service_id' => $catalog['iron']->id, 'quantity' => 9],
                ],
            ])
            ->assertRedirect(route('laundry-orders.receipt', ['sale' => $sale, 'then' => 'pos']));

        $this->assertSame(1, Sale::query()->where('client_token', 'sizes')->count());
        $this->assertSame(800.0, (float) $sale->fresh()->total);
    }

    public function test_an_order_can_be_edited_without_changing_its_number_or_saved_price(): void
    {
        $catalog = $this->catalog();
        $this->actingAsAdmin()->post(route('laundry-pos.store'), $this->orderPayload($catalog, 'edit-me'));
        $sale = Sale::query()->where('client_token', 'edit-me')->first();
        $number = $sale->number;

        $this->actingAsAdmin()
            ->get(route('laundry-orders.edit', $sale))
            ->assertOk()
            ->assertSee('Edit ' . $sale->number)
            ->assertSee('Update')
            ->assertSee('Normal Washing');

        $payload = $this->orderPayload($catalog, 'ignored');
        unset($payload['client_token'], $payload['payment_mode']);
        $payload['lines'][0]['quantity'] = 6;
        $payload['note'] = 'Changed';

        $this->actingAsAdmin()
            ->put(route('laundry-orders.update', $sale), $payload)
            ->assertRedirect(route('laundry-orders.index'));

        $sale->refresh();
        $this->assertSame($number, $sale->number);
        $this->assertSame(1810.0, (float) $sale->total);
        $this->assertStringContainsString('Note: Changed', $sale->notes);
        $this->assertSame(1, Sale::query()->where('document_type', Sale::TYPE_LAUNDRY_ORDER)->count());

        $catalog['wash']->update(['price' => 999]);
        $this->actingAsAdmin()
            ->put(route('laundry-orders.update', $sale), $payload)
            ->assertRedirect(route('laundry-orders.index'));

        $this->assertSame(100.0, (float) $sale->fresh()->items()->where('name', 'Normal Washing')->value('unit_price'));
        $this->assertSame(1810.0, (float) $sale->fresh()->total);

        $this->actingAsAdmin()
            ->post(route('laundry-orders.pay', $sale), ['amount' => 1810, 'method' => 'cash'])
            ->assertRedirect();

        $tooSmall = $payload;
        $tooSmall['lines'] = [
            ['service_id' => $catalog['iron']->id, 'quantity' => 1],
        ];
        $this->actingAsAdmin()
            ->from(route('laundry-orders.edit', $sale))
            ->put(route('laundry-orders.update', $sale), $tooSmall)
            ->assertSessionHasErrors('lines');

        $sale->refresh();
        $this->assertSame($number, $sale->number);
        $this->assertSame(1810.0, (float) $sale->total);
    }

    /**
     * @return array<string, mixed>
     */
    private function catalog(): array
    {
        $wash = $this->service('Normal Washing', 'washing', 'per_kg', 100, 1);
        $duvet = $this->service('Duvet Washing', 'washing', 'per_item', 300);
        $rates = [];
        foreach (['Single' => 300, 'Double' => 400, 'King' => 500] as $name => $price) {
            $rates[$name] = LaundryServiceRate::query()->create([
                'company_id' => $this->company->id,
                'laundry_service_id' => $duvet->id,
                'name' => $name,
                'price' => $price,
                'is_active' => true,
            ]);
        }

        return [
            'wash' => $wash,
            'duvet' => $duvet,
            'rates' => $rates,
            'iron' => $this->service('Ironing', 'ironing', 'per_kg', 80),
            'blanket' => $this->service('Blanket Dry Cleaning', 'dry_cleaning', 'per_item', 250),
        ];
    }

    public function test_order_status_board_groups_pending_and_delivered(): void
    {
        $catalog = $this->catalog();

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), $this->orderPayload($catalog, 'board-pending'))
            ->assertRedirect();

        $pending = Sale::query()->where('client_token', 'board-pending')->first();
        $pending->update(['laundry_status' => 'washing', 'due_date' => '2026-11-18']);

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), array_merge($this->orderPayload($catalog, 'board-ready'), [
                'delivery_date' => now()->toDateString(),
            ]))
            ->assertRedirect();

        $ready = Sale::query()->where('client_token', 'board-ready')->first();
        $this->assertSame('received', $ready->laundry_status);

        $this->actingAsAdmin()
            ->get(route('laundry-orders.board'))
            ->assertOk()
            ->assertSee('Order Status')
            ->assertSee('Factory service')
            ->assertSee('Ironing & packaging')
            ->assertSee('Ready To Deliver')
            ->assertSee('Delivered')
            ->assertSee($pending->number)
            ->assertSee($ready->number)
            ->assertSee('All stores')
            ->assertSee('Sort: Delivery date')
            ->assertSee('draggable="true"', false);

        $this->actingAsAdmin()
            ->postJson(route('laundry-orders.status', $ready), ['laundry_status' => 'ready'])
            ->assertOk()
            ->assertJson(['status' => 'ready']);
        $this->assertSame('ready', $ready->fresh()->laundry_status);

        $this->actingAsAdmin()
            ->get(route('laundry-orders.board', ['period' => 'today']))
            ->assertOk()
            ->assertSee($ready->number)
            ->assertDontSee($pending->number);

        $this->actingAsAdmin()
            ->get(route('laundry-orders.board', ['from' => '2026-11-18', 'to' => '2026-11-18']))
            ->assertOk()
            ->assertSee('Custom range')
            ->assertSee('From date', false)
            ->assertSee($pending->number)
            ->assertDontSee($ready->number);
    }

    public function test_view_button_opens_order_details_and_takes_payment(): void
    {
        $catalog = $this->catalog();
        $this->customer->update(['phone' => '0712345678']);

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), $this->orderPayload($catalog, 'view-order'))
            ->assertRedirect();

        $sale = Sale::query()->where('client_token', 'view-order')->first();

        $this->actingAsAdmin()
            ->get(route('laundry-orders.index'))
            ->assertOk()
            ->assertSee('View');

        $this->actingAsAdmin()
            ->get(route('laundry-orders.show', $sale))
            ->assertOk()
            ->assertSee('Order Details')
            ->assertSee($sale->number)
            ->assertSee('Guest')
            ->assertSee('A4')
            ->assertSee('Normal Washing')
            ->assertSee('Add Payment')
            ->assertSee('Amount paid')
            ->assertSee('Type the amount the client paid.')
            ->assertSee('Change to')
            ->assertSee('Send Picked Up')
            ->assertSee('wa.me/254712345678', false)
            ->assertSee('Tag');

        $this->actingAsAdmin()
            ->from(route('laundry-orders.show', $sale))
            ->post(route('laundry-orders.pay', $sale), [
                'amount' => 100,
                'method' => 'cash',
                'notes' => 'Part payment',
                'paid_at' => '2026-11-21',
            ])
            ->assertRedirect(route('laundry-orders.show', $sale));

        $sale->refresh();
        $this->assertSame(100.0, (float) $sale->paid_amount);
        $this->assertSame('Part payment', $sale->payments()->orderByDesc('id')->value('notes'));

        $this->actingAsAdmin()
            ->get(route('laundry-orders.tag', $sale))
            ->assertOk()
            ->assertSee($sale->number)
            ->assertSee('Print tags')
            ->assertSee('Guest')
            ->assertSee('0712345678')
            ->assertSee('Partial')
            ->assertSee('1/2');

        $this->actingAsAdmin()
            ->get(route('products.labels'))
            ->assertOk()
            ->assertSee('Customer name, phone, or order number');

        $this->actingAsAdmin()
            ->getJson(route('products.labels.orders', ['q' => '0712345678']))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $sale->id,
                'payment' => 'Partial',
                'phone' => '0712345678',
            ]);

        $this->actingAsAdmin()
            ->post(route('products.labels.orders.preview'), [
                'items' => [$sale->id => 2],
            ])
            ->assertOk()
            ->assertSee('Guest')
            ->assertSee('0712345678')
            ->assertSee('Partial')
            ->assertSee($sale->number)
            ->assertSee('1/2');
    }

    private function service(string $name, string $section, string $method, float $price, ?float $minimum = null): LaundryService
    {
        return LaundryService::query()->create([
            'company_id' => $this->company->id,
            'section' => $section,
            'name' => $name,
            'pricing_method' => $method,
            'price' => $price,
            'min_billable_weight' => $minimum,
            'is_independent' => true,
            'is_optional' => $section !== 'washing',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $catalog
     * @return array<string, mixed>
     */
    private function orderPayload(array $catalog, string $token): array
    {
        return [
            'client_token' => $token,
            'customer_id' => $this->customer->id,
            'delivery_date' => '2026-11-20',
            'shelf' => 'A4',
            'garment_name' => 'Guest',
            'note' => 'Rush',
            'instructions' => 'Handle with care',
            'discount' => 0,
            'payment_mode' => 'unpaid',
            'lines' => [
                ['service_id' => $catalog['wash']->id, 'quantity' => 5],
                ['service_id' => $catalog['duvet']->id, 'rate_id' => $catalog['rates']['Double']->id, 'quantity' => 2],
                ['service_id' => $catalog['iron']->id, 'quantity' => 2],
                ['service_id' => $catalog['blanket']->id, 'quantity' => 1],
            ],
        ];
    }
}
