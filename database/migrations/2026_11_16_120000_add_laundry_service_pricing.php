<?php

use App\Support\LaundryCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddLaundryServicePricing extends Migration
{
    public function up()
    {
        Schema::create('laundry_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('section', 32);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('pricing_method', 16);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('min_billable_weight', 10, 3)->nullable();
            $table->boolean('is_independent')->default(true);
            $table->boolean('is_optional')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'section', 'is_active']);
        });

        Schema::create('laundry_service_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('laundry_service_id')->constrained('laundry_services')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['laundry_service_id', 'is_active']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('laundry_status', 32)->nullable()->after('payment_status');
            $table->string('client_token', 64)->nullable()->after('laundry_status');
            $table->unique(['company_id', 'client_token']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('laundry_service_id')->nullable()->after('product_id')->constrained('laundry_services')->nullOnDelete();
            $table->foreignId('laundry_service_rate_id')->nullable()->after('laundry_service_id')->constrained('laundry_service_rates')->nullOnDelete();
            $table->string('pricing_method', 16)->nullable()->after('color');
            $table->string('service_section', 32)->nullable()->after('pricing_method');
            $table->decimal('measure', 15, 3)->nullable()->after('service_section');
            $table->string('measure_unit', 16)->nullable()->after('measure');
        });

        foreach (DB::table('companies')->pluck('id') as $companyId) {
            LaundryCatalog::seedCompany((int) $companyId);
        }
    }

    public function down()
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['laundry_service_id']);
            $table->dropForeign(['laundry_service_rate_id']);
            $table->dropColumn([
                'laundry_service_id',
                'laundry_service_rate_id',
                'pricing_method',
                'service_section',
                'measure',
                'measure_unit',
            ]);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'client_token']);
            $table->dropColumn(['laundry_status', 'client_token']);
        });

        Schema::dropIfExists('laundry_service_rates');
        Schema::dropIfExists('laundry_services');
    }
}
