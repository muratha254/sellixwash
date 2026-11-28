<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\Sale;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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
            ->assertRedirect(route('portal.company', ['company' => $this->company->slug]));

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
        ])->assertRedirect(route('portal.company', ['company' => $this->company->slug]));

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
            ->assertSee(route('portal.company', ['company' => $this->company->slug]), false)
            ->assertSee($this->company->name)
            ->assertSee('<svg', false);

        $this->get(route('pwa.portal-manifest'))
            ->assertOk()
            ->assertJsonPath('start_url', route('portal.home'))
            ->assertJsonPath('display', 'standalone');
    }

    public function test_a_company_portal_does_not_open_another_companys_customer(): void
    {
        $other = Company::query()->create([
            'name' => 'River Wash',
            'slug' => 'river-wash-' . Str::lower(Str::random(4)),
            'address' => '2 River Road',
            'city' => 'Nairobi',
            'country' => 'Kenya',
            'phone' => '0711000000',
            'email' => 'river@wash.local',
            'currency_code' => 'KES',
            'currency_symbol' => 'KSh',
            'is_active' => true,
        ]);
        $branch = Branch::query()->create([
            'company_id' => $other->id,
            'name' => 'RIVER',
            'code' => 'RV1',
            'is_default' => true,
            'is_active' => true,
        ]);
        Customer::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'SHARED CUSTOMER',
            'phone' => '0700111222',
            'mobile' => '0700111222',
            'is_walk_in' => false,
            'is_active' => true,
            'portal_pin' => Hash::make('1111'),
        ]);
        Customer::query()->create([
            'company_id' => $other->id,
            'branch_id' => $branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'RIVER CUSTOMER',
            'phone' => '0700111222',
            'mobile' => '0700111222',
            'is_walk_in' => false,
            'is_active' => true,
            'portal_pin' => Hash::make('2222'),
        ]);

        $this->get(route('portal.company', ['company' => $other->slug]))
            ->assertOk()
            ->assertSee('River Wash')
            ->assertSee('Customer sign in');

        $this->post(route('portal.company.login', ['company' => $other->slug]), [
            'phone' => '0700111222',
            'pin' => '1111',
        ])->assertSessionHas('error');

        $this->post(route('portal.company.login', ['company' => $other->slug]), [
            'phone' => '0700111222',
            'pin' => '2222',
        ])->assertRedirect(route('portal.company', ['company' => $other->slug]));

        $this->get(route('portal.company', ['company' => $other->slug]))
            ->assertOk()
            ->assertSee('RIVER CUSTOMER')
            ->assertDontSee('SHARED CUSTOMER');

        $this->get(route('pwa.portal-company-manifest', ['company' => $other->slug]))
            ->assertOk()
            ->assertJsonPath('start_url', route('portal.company', ['company' => $other->slug]))
            ->assertJsonPath('name', 'River Wash');
    }

    public function test_a_customer_can_register_on_their_laundry_portal(): void
    {
        $this->get(route('portal.company', ['company' => $this->company->slug]))
            ->assertOk()
            ->assertSee($this->company->name)
            ->assertSee('Customer sign in')
            ->assertSee('Create account')
            ->assertDontSee('Welcome');

        $this->post(route('portal.company.register', ['company' => $this->company->slug]), [
            'name' => 'Amina Otieno',
            'phone' => '0799000111',
            'pin' => '4321',
            'pin_confirmation' => '4321',
            'form' => 'register',
        ])->assertRedirect(route('portal.company', ['company' => $this->company->slug]));

        $this->get(route('portal.company', ['company' => $this->company->slug]))
            ->assertOk()
            ->assertSee('AMINA OTIENO');

        $this->post(route('portal.logout'));

        $this->post(route('portal.company.register', ['company' => $this->company->slug]), [
            'name' => 'Someone Else',
            'phone' => '0799000111',
            'pin' => '9999',
            'pin_confirmation' => '9999',
            'form' => 'register',
        ])->assertSessionHas('error');

        $this->assertSame(1, Customer::query()->where('mobile', '0799000111')->count());
    }
}
