<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesSellixWorld;
use Tests\TestCase;

class SidebarMenuTest extends TestCase
{
    use CreatesSellixWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSellixWorld();
    }

    public function test_super_admin_sees_the_modules_their_role_allows(): void
    {
        $this->actingAsAdmin()
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('menu-label">Dashboard', false)
            ->assertSee('menu-label">Item Master', false)
            ->assertSee('menu-label">User Management', false)
            ->assertDontSee('menu-label">Human Resource', false)
            ->assertDontSee('menu-label">Delivery & Dispatch', false)
            ->assertSee('menu-label">Delivery Boy', false)
            ->assertSee('menu-label">Pickup &amp; Delivery', false)
            ->assertSee('menu-label">Reports Manager', false)
            ->assertSee('menu-label">Purchase', false)
            ->assertSee('Purchase List', false)
            ->assertSee(route('suppliers.index'), false)
            ->assertSee('Sales Reports', false)
            ->assertSee('Transaction Report', false)
            ->assertSee('Service Report', false)
            ->assertSee('Daily Report', false)
            ->assertSee('Earnings Report', false)
            ->assertDontSee('Stock/Products Reports', false)
            ->assertDontSee('Loyalty Points Report', false)
            ->assertDontSee('Expired Items Report', false)
            ->assertDontSee('Employee Clearance', false)
            ->assertDontSee('Cashier Clearance', false)
            ->assertDontSee('Item Sales Report', false)
            ->assertDontSee('Items Category-Summary', false)
            ->assertDontSee('Item Sales Report-Summary', false);
    }

    public function test_cashier_sidebar_hides_modules_outside_the_role(): void
    {
        $this->actingAsCashier()
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('menu-label">Dashboard', false)
            ->assertDontSee('menu-label">Transaction Entry', false)
            ->assertDontSee('menu-label">Transaction Report', false)
            ->assertSee('Reports Manager', false)
            ->assertSee('Transaction Report', false)
            ->assertDontSee('Service Report', false)
            ->assertDontSee('Daily Report', false)
            ->assertDontSee('Earnings Report', false)
            ->assertSee('Change Password', false)
            ->assertDontSee('menu-label">Purchase', false)
            ->assertDontSee('User Management', false)
            ->assertDontSee('Chart of Accounts', false)
            ->assertDontSee('Human Resource', false);

        $this->get(route('purchases.index'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_inventory_manager_sees_only_the_report_groups_they_can_open(): void
    {
        $this->actingAsInventoryManager()
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('menu-label">Reports Manager', false)
            ->assertDontSee('Stock/Products Reports', false)
            ->assertDontSee('Loyalty Points Report', false)
            ->assertDontSee('Expired Items Report', false)
            ->assertSee('Purchase Report', false)
            ->assertDontSee('Employee Clearance', false)
            ->assertDontSee('Tax Report', false)
            ->assertDontSee('User Management', false);

        $this->get(route('reports.sales.sales'))->assertForbidden();
        $this->get(route('reports.stock.stock'))->assertOk();
    }

    public function test_user_without_a_role_only_sees_password_and_sign_out(): void
    {
        $user = User::query()->create([
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'role_id' => null,
            'name' => 'No Role',
            'email' => 'norole@test.local',
            'username' => 'norole',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->withSession(['current_branch_id' => $this->branch->id])
            ->get(route('settings.password'))
            ->assertOk()
            ->assertSee('>Change Password', false)
            ->assertSee('menu-label">Sign out', false)
            ->assertDontSee('menu-label">Dashboard', false)
            ->assertDontSee('menu-label">Item Master', false)
            ->assertDontSee('User Management', false)
            ->assertDontSee('Company Profile', false);

        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('products.index'))->assertForbidden();
    }
}
