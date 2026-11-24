<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class ItemMasterTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_item_master_lists_branch_items_and_saves_a_new_one(): void
    {
        $this->actingAsAdmin()
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Item Master')
            ->assertSee('Manage laundry items')
            ->assertSee('Test Widget')
            ->assertSee('Add Item');

        $this->actingAsAdmin()
            ->post(route('products.master.store'), [
                'item_name' => 'BATH TOWEL WASH',
                'rate' => 35,
            ])
            ->assertRedirect(route('products.index'));

        $item = Product::query()->where('name', 'BATH TOWEL WASH')->first();
        $this->assertNotNull($item);
        $this->assertEquals(35.0, (float) $item->selling_price);
        $this->assertFalse((bool) $item->manage_stock);

        $this->actingAsAdmin()
            ->put(route('products.master.update', $item), [
                'item_name' => 'HAND TOWEL WASH',
                'rate' => 20,
            ])
            ->assertRedirect(route('products.index'));

        $this->actingAsAdmin()
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('HAND TOWEL WASH')
            ->assertSee('20.00');
    }
}
