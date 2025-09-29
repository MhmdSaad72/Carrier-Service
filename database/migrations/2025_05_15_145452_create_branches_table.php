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
        Schema::create('branches', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('carrier_id');
            $table->unsignedBigInteger('carrier_service_id')->nullable();
            $table->unsignedBigInteger('city_id');
            $table->unsignedBigInteger('country_id');
            $table->jsonb('src_identifier');
            $table->string('label_ar');
            $table->string('label_en');
            $table->string('address')->nullable();
            $table->string('sa_short_address')->nullable();
            $table->jsonb('location')->nullable();
            $table->jsonb('api_data')->nullable();
            $table->datetimes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
