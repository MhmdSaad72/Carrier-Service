<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hyperf\Contract\Arrayable;

class ServiceWeightSpecs implements Arrayable
{
    use MakeObjectTrait;

    public function __construct(
        public int|float $std_weight_limit = 15,
        public int|float $extra_weight_unit_value = 1,
        public int|float $extra_weight_fees = 1.15,
        public int|float $max_permitted_weight = 200,
        public int $max_parcels_count = 5,
        public ?float $max_parcel_weight = null,
        //public string|WeightCalcMethod $weight_calc = WeightCalcMethod::ACTUAL_KG,
        public bool $ignore_weight_in_pricing = false,
    ) {
        //$this->weight_calc = in_array($weight_calc, WeightCalcMethod::getValues()) ? $weight_calc : 'actual';
    }

    public function __invoke(): array
    {
        return $this->toArray();
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return [
            'std_weight_limit' => $this->std_weight_limit,
            'extra_weight_unit_value' => $this->extra_weight_unit_value,
            'extra_weight_fees' => $this->extra_weight_fees,
            'max_permitted_weight' => $this->max_permitted_weight,
            'max_parcels_count' => $this->max_parcels_count,
            'max_parcel_weight' => $this->max_parcel_weight,
            //'weight_calc' => $this->weight_calc
        ];
    }
}
