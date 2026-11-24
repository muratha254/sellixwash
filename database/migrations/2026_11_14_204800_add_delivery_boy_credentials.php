<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeliveryBoyCredentials extends Migration
{
    public function up()
    {
        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->string('password')->nullable()->after('aadhar');
            $table->string('photo_path')->nullable()->after('password');
            $table->string('address')->nullable()->after('photo_path');
        });
    }

    public function down()
    {
        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->dropColumn(['password', 'photo_path', 'address']);
        });
    }
}
