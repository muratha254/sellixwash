<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SetLaundrySystemBranding extends Migration
{
    public function up()
    {
        $this->replace('Sellix POS', 'Laundry System');
        $this->replace('Sellix Demo Shop', 'Laundry Demo Shop');
    }

    public function down()
    {
        $this->replace('Laundry Demo Shop', 'Sellix Demo Shop');
        $this->replace('Laundry System', 'Sellix POS');
    }

    protected function replace(string $from, string $to): void
    {
        foreach (['settings', 'setting'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (Schema::hasColumn($table, 'value')) {
                $rows = DB::table($table)->where('value', 'like', '%' . $from . '%')->get();
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update([
                        'value' => str_replace($from, $to, (string) $row->value),
                    ]);
                }
            }

            if (Schema::hasColumn($table, 'powered_by')) {
                $rows = DB::table($table)->where('powered_by', 'like', '%' . $from . '%')->get();
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update([
                        'powered_by' => str_replace($from, $to, (string) $row->powered_by),
                    ]);
                }
            }
        }

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'name')) {
            DB::table('companies')->where('name', $from)->update(['name' => $to]);
        }
    }
}
