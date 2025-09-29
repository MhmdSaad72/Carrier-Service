<?php

declare(strict_types=1);

namespace App\Http\Requests\Traits;

use App\Services\CityResolver;
use Hypervel\Support\Str;

trait CityResolutionTrait
{
    protected function resolveCityData(array &$data): void
    {
        $serviceSlug = data_get($data, 'carrier_service_slug');
        $sCityData = CityResolver::getCityForCarrierValueFromStr($this->input("shipper_city"), $serviceSlug);
        $cCityData = CityResolver::getCityForCarrierValueFromStr($this->input("consignee_city"), $serviceSlug);
        $data['shipper_city'] = $sCityData['city'];
        $data['shipper_city_id'] = $sCityData['city_id'];
        $data['consignee_city'] = $cCityData['city'];
        $data['consignee_city_id'] = $cCityData['city_id'];
    }

    protected function resolvePairingStatus(array &$data)
    {
        $serviceSlug = data_get($data, 'carrier_service_slug');
        if (!isset($serviceSlug, $data['shipper_city_id'], $data['consignee_city_id'])) {
            $data['is_pairable'] = false;
            return;
        };

        $overrideFlag = $this->input('is_pairable');
        if (Str::contains($serviceSlug, ['third_mile_dom_dry_stddlv_stdwt', 'third_mile'])) {
            $isPairable = $this->fallbackThirdMilePairing($serviceSlug, $data);
        } else {
            $isPairable = CityResolver::isPairableCitiesForCarrier($data['shipper_city_id'], $data['consignee_city_id'], $serviceSlug);
        }
        $data['is_pairable'] = $overrideFlag ?? $isPairable;
    }

    protected function fallbackThirdMilePairing(string $serviceSlug, array &$data): bool
    {
        $isPairable = CityResolver::isPairableCitiesForCarrier($data['shipper_city_id'], $data['consignee_city_id'], $serviceSlug);
        if (!$isPairable) {
            $serviceSlug = 'smsa_dom_dry_stddlv_stdwt';
            $isPairable = CityResolver::isPairableCitiesForCarrier($data['shipper_city_id'], $data['consignee_city_id'], $serviceSlug);
            $data['carrier_service_slug'] = $$isPairable ? $serviceSlug : 'third_mile_dom_dry_stddlv_stdwt';
        }
        return $isPairable;
    }
}
