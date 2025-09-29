<?php

declare(strict_types=1);

namespace App\Http\Requests\Traits;

use App\Models\Carrier;
use App\Services\CityResolver;

trait CarrierResolutionTrait
{
    protected function resolveCarrierIds(array &$data)
    {
        $fallbackId = $this->input('fallback_carrier_id');
        $carrierId = request()->getAttribute('carrier_id');
        $carrierServiceId = request()->getAttribute('carrier_service_id');

        if (!$data['is_pairable'] && $fallbackId && $carrierId && $fallbackId !== $carrierId) {
            $carrierId = $fallbackId;
            $carrier = Carrier::resolveInstance($fallbackId, true);
            $carrierServiceId = $carrier?->getDefaultService()?->id;
            $data['shipping_company'] = $data['carrier'] = $carrier?->carrier;
            foreach (['shipper', 'consignee'] as $type) {
                $data["{$type}_city"] ??= CityResolver::getCityForCarrierValueFromStr($this->input("{$type}_city"), $data['shipping_company'])['city'];
                $data["{$type}_city_id"] ??= CityResolver::getCityForCarrierValueFromStr($this->input("{$type}_city"), $data['shipping_company'])['city_id'];
            }
            $this->resolvePairingStatus($data);
        }
        $data['carrier_id'] = $carrierId;
        $data['carrier_service_id'] = $carrierServiceId;
    }
}
