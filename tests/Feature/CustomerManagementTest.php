<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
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

    public function test_clicking_a_customer_opens_their_transactions(): void
    {
        $customer = Customer::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'PETER MUNIU',
            'phone' => '0716036921',
            'mobile' => '0716036921',
            'is_walk_in' => false,
            'is_active' => true,
        ]);
        $other = Customer::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'type' => Customer::TYPE_REGULAR,
            'name' => 'JOHN DOE',
            'is_walk_in' => false,
            'is_active' => true,
        ]);

        $sale = Sale::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->admin->id,
            'customer_id' => $customer->id,
            'document_type' => Sale::TYPE_LAUNDRY_ORDER,
            'number' => 'LO-PETER',
            'sale_date' => '2026-11-24',
            'status' => Sale::STATUS_COMPLETED,
            'payment_status' => Sale::PAYMENT_UNPAID,
            'laundry_status' => 'washing',
            'subtotal' => 100,
            'total' => 100,
            'paid_amount' => 0,
            'balance' => 100,
        ]);
        SaleItem::query()->create([
            'company_id' => $this->company->id,
            'sale_id' => $sale->id,
            'name' => 'Normal Washing',
            'quantity' => 1,
            'measure' => 1,
            'measure_unit' => 'kg',
            'unit_price' => 100,
            'line_total' => 100,
        ]);
        Sale::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->admin->id,
            'customer_id' => $other->id,
            'document_type' => Sale::TYPE_LAUNDRY_ORDER,
            'number' => 'LO-JOHN',
            'sale_date' => '2026-11-24',
            'status' => Sale::STATUS_COMPLETED,
            'payment_status' => Sale::PAYMENT_PAID,
            'laundry_status' => 'ready',
            'subtotal' => 50,
            'total' => 50,
            'paid_amount' => 50,
            'balance' => 0,
        ]);

        $this->actingAsAdmin()
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('View')
            ->assertSee(route('customers.transactions', $customer), false);

        $this->actingAsAdmin()
            ->get(route('customers.transactions', $customer))
            ->assertOk()
            ->assertSee('PETER MUNIU')
            ->assertSee('LO-PETER')
            ->assertSee('Normal Washing')
            ->assertSee('KSh 100.00')
            ->assertSee('Washing')
            ->assertSee('Unpaid')
            ->assertDontSee('LO-JOHN')
            ->assertDontSee('JOHN DOE');
    }
}
