<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Support\PermissionCatalog;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class BuyingPricePermissionTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_role_form_offers_view_item_buying_price_and_cashier_does_not_receive_it(): void
    {
        $this->actingAsAdmin()
            ->get(route('roles.create'))
            ->assertOk()
            ->assertSee('View Item Buying Price');

        $this->assertFalse(
            $this->roles[PermissionCatalog::CASHIER]->permissions()->where('name', 'products.view_cost')->exists()
        );
        $this->assertTrue($this->admin->fresh(['role.permissions'])->hasPermission('products.view_cost'));
    }

    public function test_super_admin_can_see_the_item_buying_price(): void
    {
        $this->actingAsAdmin()
            ->get(route('products.show', $this->product))
            ->assertOk()
            ->assertSee('50.00', false);

        $this->actingAsAdmin()
            ->getJson(route('products.search', ['q' => 'Widget']))
            ->assertOk()
            ->assertJsonFragment(['purchase_price' => 50]);
    }

    public function test_cashier_cannot_see_buying_prices_and_can_still_open_pos(): void
    {
        $this->actingAsCashier()
            ->get(route('products.show', $this->product))
            ->assertOk()
            ->assertDontSee('50.00', false)
            ->assertDontSee('Cost P', false);

        $search = $this->getJson(route('products.search', ['q' => 'Widget']))->assertOk();
        $this->assertStringNotContainsString('purchase_price', $search->getContent());

        $pos = $this->getJson(route('pos.search', ['q' => 'Widget']))->assertOk();
        $this->assertStringNotContainsString('"cost"', $pos->getContent());

        $this->get(route('pos.index'))->assertOk();
    }

    public function test_manager_sees_buying_prices_only_while_the_permission_is_granted(): void
    {
        $manager = $this->makeUser('Branch Manager', 'manager@test.local', 'manager', PermissionCatalog::BRANCH_MANAGER);

        $this->actingAs($manager->fresh(['role.permissions']))
            ->withSession(['current_branch_id' => $this->branch->id])
            ->get(route('products.show', $this->product))
            ->assertOk()
            ->assertSee('50.00', false);

        $permissionId = Permission::query()->where('name', 'products.view_cost')->value('id');
        $this->roles[PermissionCatalog::BRANCH_MANAGER]->permissions()->detach($permissionId);

        $this->actingAs($manager->fresh(['role.permissions']))
            ->withSession(['current_branch_id' => $this->branch->id])
            ->get(route('products.show', $this->product))
            ->assertOk()
            ->assertDontSee('50.00', false);
    }

    public function test_price_update_without_permission_does_not_change_or_reveal_the_buying_price(): void
    {
        $permissionId = Permission::query()->where('name', 'products.view_cost')->value('id');
        $this->roles[PermissionCatalog::INVENTORY_MANAGER]->permissions()->detach($permissionId);

        $this->actingAsInventoryManager()
            ->post(route('stock.price', $this->product), [
                'purchase_price' => 9,
                'selling_price' => 120,
                'wholesale_price' => 110,
                'promo_price' => 0,
                'control_account' => 'migration_control',
            ])
            ->assertRedirect();

        $this->assertSame('50.00', $this->product->fresh()->purchase_price);
        $this->assertSame('120.00', $this->product->fresh()->selling_price);

        $report = $this->get(route('reports.stock.price-list', [
            'show' => 1,
            'display_cost' => 'show',
        ]))->assertOk();

        $report->assertDontSee('50.00', false);
        $report->assertDontSee('>9.00<', false);
    }
}
