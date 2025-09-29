<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hypervel\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('carrier_city', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('carrier_id')->unsigned();
            $table->bigInteger('city_id')->unsigned();
            $table->string('city_name_ar');
            $table->string('city_name_en');
            $table->boolean('applicable_for_pickup')->default(false);
            $table->string('region_entity')->nullable();
            $table->json('remarks')->nullable();
            $table->boolean('is_consignee')->default(true);
            $table->boolean('is_shipper')->default(true);
            $table->bigInteger('parent_city_id')->unsigned()->nullable();
            $table->bigInteger('country_id')->unsigned()->default(1);
            $table->bigInteger('carrier_service_id')->unsigned()->nullable();
            $table->datetimes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carrier_city');
    }
};
