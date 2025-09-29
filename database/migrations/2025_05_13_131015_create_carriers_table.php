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
        Schema::create('carriers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('carrier');
            $table->string('logo')->nullable();
            $table->string('user_label_en');
            $table->string('user_label_ar');
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->jsonb('aliases')->default('[]'); // Stores multiple alternative names
            $table->bigInteger('def_service_id')->nullable();
            $table->datetimes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};
