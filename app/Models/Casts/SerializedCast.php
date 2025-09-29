<?php

declare(strict_types=1);

namespace App\Models\Casts;

use App\ShipmentServicesHandlers\Objects\AvailabilityOptions;
use App\ShipmentServicesHandlers\Objects\DualLangObj;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesData;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use Hyperf\Contract\CastsAttributes;

class SerializedCast implements CastsAttributes
{


    /**
     * Cast the given value.
     *
     * @param  Hyperf\Database\Model\Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array  $attributes
     * @return mixed
     */
    public function get($model, string $key, $value, array $attributes)
    {
        return empty($value) ? null : match ($key) {
            'service_notes' => ServiceNotes::make($value),
            'requirements' => ServiceRequirementsSpecs::make($value),
            'weight' => ServiceWeightSpecs::make($value),
            'pickup_from_customers' => ServicePickupOpts::make($value),
            'branches_opts' => ServiceBranchesOpts::make($value),
            'drop_off_branches' => ServiceBranchesData::make($value),
            'oda_config' => ServiceODAOpts::make($value),
            'description' => DualLangObj::make($value),
            // 'location' => Location::make($value),
            'availablity_options' => AvailabilityOptions::make($value),
            default => json_decode($value)
        };
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  Hyperf\Database\Model\Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array  $attributes
     * @return mixed
     */
    public function set($model, string $key, $value, array $attributes)
    {
        //if($key == 'requirements') dd($value);
        return is_null($value) ? null : (is_array($value) ? json_encode($value) : json_encode($value?->toArray()));
    }
}
