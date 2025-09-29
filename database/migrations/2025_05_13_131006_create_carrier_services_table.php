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
        Schema::create('carrier_services', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('carrier_id');
            $table->string('slug')->index();
            $table->string('name');
            $table->string('label_en')->nullable();
            $table->string('label_ar')->nullable();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->jsonb('service_ids_for_cities_rel')->index()->nullable();
            $table->jsonb('service_categories');
            $table->string('handler_class')->nullable();
            $table->string('initiator_class')->nullable();
            $table->jsonb('service_config')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_international')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_showable')->default(true);
            $table->double('base_cc_price')->nullable();
            $table->double('base_cod_price')->nullable();
            $table->boolean('cod_available')->default(true);
            $table->string('coverage_type')->default('cities_based');
            $table->boolean('is_shipping_service')->default(true);
            $table->boolean('is_return_service')->default(false);
            $table->boolean('is_return_available')->default(false);
            $table->unsignedBigInteger('return_service_id')->nullable();
            $table->jsonb('availablity_options')->nullable();
            $table->jsonb('pickup_from_customers');
            $table->jsonb('oda_config');
            $table->jsonb('av_delivery_loc')->default(json_encode(['home']));
            $table->jsonb('branches_opts')->nullable();
            $table->jsonb('drop_off_branches')->nullable();
            $table->jsonb('weight');
            $table->jsonb('requirements');
            $table->json('service_notes')->nullable();
            $table->datetimes(); // created_at + updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carrier_services');
    }
};
