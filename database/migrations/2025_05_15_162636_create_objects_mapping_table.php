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
        Schema::create('objects_mapping', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('mappable_type');
            $table->unsignedBigInteger('mappable_id');
            $table->string('direction');
            $table->string('object_type')->nullable();
            $table->json('custom_ship_cats')->nullable();
            $table->boolean('is_default')->default(true);
            $table->json('map_obj');
            $table->datetimes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('objects_mapping');
    }
};
