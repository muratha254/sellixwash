<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RenameViewItemBuyingPricePermission extends Migration
{
    public function up()
    {
        $permission = DB::table('permissions')->where('name', 'products.view_cost')->first();
        if (! $permission) {
            return;
        }

        DB::table('permissions')->where('id', $permission->id)->update([
            'display_name' => 'View Item Buying Price',
            'module' => 'products',
            'updated_at' => now(),
        ]);

        $roleIds = DB::table('roles')
            ->whereIn('name', ['super_admin', 'company_admin'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $attached = DB::table('permission_role')
                ->where('permission_id', $permission->id)
                ->where('role_id', $roleId)
                ->exists();

            if ($attached) {
                continue;
            }

            DB::table('permission_role')->insert([
                'permission_id' => $permission->id,
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        DB::table('permissions')
            ->where('name', 'products.view_cost')
            ->update([
                'display_name' => 'View product cost prices',
                'updated_at' => now(),
            ]);
    }
}
