<?php

declare(strict_types=1);

namespace App\Traits;

use Hypervel\Support\Arr;

trait CarrierRequestTrait
{
    public function getSourceCity(?int $cityId, ?string $query = 'source_city_id')
    {
        if (empty($cityId)) return null;

        $city_rel = $this->carrier_service->getCityRelData($cityId);
        $remarks = (empty($city_rel?->remarks) || $city_rel?->remarks == '[]') ? [] : (is_array($city_rel?->remarks) ? $city_rel?->remarks : json_decode($city_rel?->remarks, true));
        return Arr::get($remarks, $query);
    }
}
