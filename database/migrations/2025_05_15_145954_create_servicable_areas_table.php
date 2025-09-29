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
        Schema::create('servicable_areas', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('area_label');
            $table->json('area_points');
            $table->unsignedBigInteger('fall_back_city_id')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('carrier_id')->nullable();
            $table->unsignedBigInteger('carrier_service_id')->nullable();
            $table->string('area_screen_shot')->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->datetimes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicable_areas');
    }
};
