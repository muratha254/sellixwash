<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLocationToLaundryPickups extends Migration
{
    public function up()
    {
        Schema::table('laundry_pickups', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('service_name')->nullable()->after('longitude');
        });
    }

    public function down()
    {
        Schema::table('laundry_pickups', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'service_name']);
        });
    }
}
