<?php

namespace Tests\Feature;

use App\Models\DeliveryBoy;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class DeliveryBoyTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_delivery_boy_page_saves_and_lists_a_profile(): void
    {
        $this->actingAsAdmin()
            ->get(route('delivery-boys.index'))
            ->assertOk()
            ->assertSee('Delivery Boy Management')
            ->assertSee('Manage delivery staff profiles, vehicles, and credentials')
            ->assertSee('Add Delivery Boy')
            ->assertSee('Delivery Boy Name')
            ->assertSee('Vehicle Type')
            ->assertSee('ID Number')
            ->assertSee('All Vehicles');

        $this->actingAsAdmin()
            ->post(route('delivery-boys.store'), [
                'name' => 'suman',
                'mobile' => '9748322349',
                'vehicle' => 'Bike',
                'password' => 'secret1',
                'address' => 'Malda',
            ])
            ->assertRedirect(route('delivery-boys.index'))
            ->assertSessionHasNoErrors();

        $boy = DeliveryBoy::query()->where('name', 'suman')->first();
        $this->assertNotNull($boy);
        $this->assertSame('Bike', $boy->vehicle);
        $this->assertSame('Malda', $boy->address);
        $this->assertNull($boy->aadhar);
        $this->assertTrue(Hash::check('secret1', $boy->password));

        $this->actingAsAdmin()
            ->get(route('delivery-boys.index'))
            ->assertOk()
            ->assertSee('suman')
            ->assertSee('9748322349')
            ->assertSee('ID Number: N/A');

        $this->actingAsAdmin()
            ->put(route('delivery-boys.update', $boy), [
                'name' => 'suman',
                'mobile' => '9748322349',
                'vehicle' => 'Van',
                'aadhar' => '1234',
                'address' => 'Station Road',
            ])
            ->assertRedirect(route('delivery-boys.index'));

        $boy->refresh();
        $this->assertSame('Van', $boy->vehicle);
        $this->assertSame('1234', $boy->aadhar);
        $this->assertSame('Station Road', $boy->address);
        $this->assertTrue(Hash::check('secret1', $boy->password));
    }
}
