<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LaundryPickup;
use App\Models\LaundryService;
use App\Models\Sale;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class OnlineOrderTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_a_portal_booking_lands_on_online_orders_and_can_be_billed_as_received(): void
    {
        $customer = Customer::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'PETER MUNIU',
            'phone' => '0799000111',
            'mobile' => '0799000111',
            'is_walk_in' => false,
            'is_active' => true,
            'portal_pin' => Hash::make('2468'),
        ]);

        $this->post(route('portal.login'), ['phone' => '0799000111', 'pin' => '2468'])
            ->assertRedirect(route('portal.company', ['company' => $this->company->slug]));

        $this->post(route('portal.book'), [
            'service_name' => 'Duvet Cleaning',
            'kind' => 'pickup',
            'pickup_date' => now()->toDateString(),
            'address' => 'Kilimani, Nairobi',
            'latitude' => -1.2921,
            'longitude' => 36.8219,
        ])->assertRedirect(route('portal.company', ['company' => $this->company->slug]));

        $pickup = LaundryPickup::query()->where('customer_id', $customer->id)->first();
        $this->assertNotNull($pickup);
        $this->assertNull($pickup->user_id);

        LaundryPickup::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'user_id' => $this->admin->id,
            'pickup_date' => now()->toDateString(),
            'kind' => LaundryPickup::KIND_PICKUP,
            'status' => LaundryPickup::STATUS_PENDING,
            'phone' => '0799000111',
            'service_name' => 'Shop counter booking',
        ]);

        $service = LaundryService::query()->create([
            'company_id' => $this->company->id,
            'section' => 'dry_cleaning',
            'name' => 'Duvet Wash',
            'pricing_method' => 'per_item',
            'price' => 400,
            'is_active' => true,
        ]);

        $this->actingAsAdmin()
            ->get(route('laundry-online.index'))
            ->assertOk()
            ->assertSee('Online order')
            ->assertSee('PETER MUNIU')
            ->assertSee('Duvet Cleaning')
            ->assertSee('Take to POS')
            ->assertSee('class="menu-count">1', false)
            ->assertDontSee('Shop counter booking');

        $this->actingAsAdmin()
            ->get(route('laundry-pos.index', ['pickup' => $pickup->id]))
            ->assertOk()
            ->assertSee('Online order')
            ->assertSee('Duvet Cleaning')
            ->assertSee('Enter the item details below to bill this customer.');

        $this->actingAsAdmin()
            ->post(route('laundry-pos.store'), [
                'customer_id' => $customer->id,
                'pickup_id' => $pickup->id,
                'delivery_date' => now()->toDateString(),
                'payment_mode' => 'unpaid',
                'discount' => 0,
                'lines' => [
                    ['service_id' => $service->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect();

        $sale = Sale::query()->where('customer_id', $customer->id)->where('document_type', Sale::TYPE_LAUNDRY_ORDER)->first();
        $this->assertNotNull($sale);
        $this->assertSame('received', $sale->laundry_status);
        $pickup->refresh();
        $this->assertSame($sale->id, $pickup->sale_id);

        $this->actingAsAdmin()
            ->get(route('laundry-online.index', ['status' => 'received']))
            ->assertOk()
            ->assertSee('Items received')
            ->assertSee('Duvet Wash')
            ->assertSee($sale->number);
    }
}
