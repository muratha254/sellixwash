<?php

namespace Tests\Feature;

use App\Models\Customer;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_customer_management_saves_a_coded_account_and_lists_it(): void
    {
        $this->actingAsAdmin()
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Customer Management')
            ->assertSee('Manage your customer accounts')
            ->assertSee('Add Customer')
            ->assertSee('CC0001')
            ->assertDontSee('Walk-in Customer');

        $this->actingAsAdmin()
            ->post(route('customers.master.store'), [
                'customer_name' => 'Mangoleav Hotel',
                'mobile' => '0700111222',
                'address' => 'Malda',
            ])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasNoErrors();

        $customer = Customer::query()->where('name', 'MANGOLEAV HOTEL')->first();
        $this->assertNotNull($customer);
        $this->assertSame('CC0001', $customer->customer_code);
        $this->assertSame('0700111222', $customer->mobile);
        $this->assertFalse((bool) $customer->is_walk_in);

        $this->actingAsAdmin()
            ->post(route('customers.master.store'), [
                'customer_name' => 'Papilio Hotel',
            ])
            ->assertRedirect(route('customers.index'));

        $second = Customer::query()->where('name', 'PAPILIO HOTEL')->first();
        $this->assertNotNull($second);
        $this->assertSame('CC0002', $second->customer_code);

        $this->actingAsAdmin()
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('CC0001')
            ->assertSee('CC0002')
            ->assertSee('CC0003')
            ->assertSee('MANGOLEAV HOTEL')
            ->assertSee('Malda');

        $this->actingAsAdmin()
            ->put(route('customers.master.update', $customer), [
                'customer_name' => 'Papilio Guest Laundry',
                'mobile' => '0711000000',
                'address' => 'Station Road',
            ])
            ->assertRedirect(route('customers.index'));

        $customer->refresh();
        $this->assertSame('CC0001', $customer->customer_code);
        $this->assertSame('PAPILIO GUEST LAUNDRY', $customer->name);
    }
}
