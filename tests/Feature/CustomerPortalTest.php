<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\Sale;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_customer_can_follow_laundry_and_the_shop_can_show_an_install_code(): void
    {
        $customer = Customer::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'JANE WANJIKU',
            'phone' => '0712345678',
            'mobile' => '0712345678',
            'is_walk_in' => false,
            'is_active' => true,
            'portal_pin' => Hash::make('2468'),
        ]);

        $sale = Sale::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->admin->id,
            'customer_id' => $customer->id,
            'document_type' => Sale::TYPE_LAUNDRY_ORDER,
            'number' => 'LO-PORTAL',
            'sale_date' => '2026-11-24',
            'status' => Sale::STATUS_COMPLETED,
            'payment_status' => Sale::PAYMENT_UNPAID,
            'laundry_status' => 'washing',
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'balance' => 100,
        ]);

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('Customer sign in')
            ->assertSee('Install App');

        $this->post(route('portal.login'), ['phone' => '0712345678', 'pin' => '0000'])
            ->assertSessionHas('error');

        $this->post(route('portal.login'), ['phone' => '254712345678', 'pin' => '2468'])
            ->assertRedirect(route('portal.home'));

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('JANE WANJIKU')
            ->assertSee('What Service Do You Need Today?')
            ->assertSee('Dry Cleaning')
            ->assertSee('Duvet Cleaning')
            ->assertSee('Shoe Cleaning')
            ->assertSee('LO-PORTAL')
            ->assertSee('In progress')
            ->assertSee('Washing')
            ->assertSee('Amount to pay')
            ->assertSee('KSh 100.00')
            ->assertSee('Unpaid');

        $this->post(route('portal.book'), [
            'service_name' => 'Dry Cleaning',
            'kind' => 'pickup',
            'pickup_date' => now()->toDateString(),
            'address' => 'Kilimani, Nairobi',
            'latitude' => -1.2921,
            'longitude' => 36.8219,
        ])->assertRedirect(route('portal.home'));

        $this->assertDatabaseHas('laundry_pickups', [
            'customer_id' => $customer->id,
            'service_name' => 'Dry Cleaning',
            'address' => 'Kilimani, Nairobi',
        ]);

        $this->actingAsAdmin()
            ->post(route('laundry-orders.status', $sale), ['laundry_status' => 'ready'])
            ->assertRedirect();

        $this->assertSame(1, CustomerNotification::query()->where('customer_id', $customer->id)->count());

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('Ready for delivery')
            ->assertSee('Order LO-PORTAL is ready for delivery.');

        $this->getJson(route('portal.alerts'))
            ->assertOk()
            ->assertJsonPath('alerts.0.title', 'Ready for delivery');

        $this->actingAsAdmin()
            ->get(route('customers.portal'))
            ->assertOk()
            ->assertSee('Scan to install')
            ->assertSee(route('portal.home'), false)
            ->assertSee('<svg', false);

        $this->get(route('pwa.portal-manifest'))
            ->assertOk()
            ->assertJsonPath('start_url', route('portal.home'))
            ->assertJsonPath('display', 'standalone');
    }
}
