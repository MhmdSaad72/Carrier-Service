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
        Schema::create('service_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('category_division_id');
            $table->string('category');
            $table->boolean('active')->default(true);
            $table->string('label_en');
            $table->string('label_ar');
            $table->text('desc_en');
            $table->text('desc_ar');
            $table->json('icon')->default('{"web":"service_category_default.png","mobile":"service_category_default.png"}');
            $table->datetimes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_categories');
    }
};
