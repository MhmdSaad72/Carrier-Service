<?php

declare(strict_types=1);

namespace App\Integrations;

use App\Contracts\CSrvClientInterface;
use App\Models\Carrier;
use App\Models\CarrierService;
use Hypervel\Support\Facades\Log;

class CSrvClientFactory
{

    public static function detectClient($data, $initiateFor = 'create'): ?CSrvClientInterface
    {
        if (isset($data['carrier_service_id']) || isset($data['carrier_service_slug'])) {
            return self::detectClientByService($data['carrier_service_id'] ?? $data['carrier_service_slug'], $initiateFor);
        }
        if (isset($data['carrier_id']) || isset($data['carrier']) || isset($data['shipping_company'])) {
            return self::detectClientByCarrier($data['carrier_id'] ?? ($data['carrier'] ?? $data['shipping_company']), $initiateFor);
        }
        return null;
    }


    public static function detectClientByService(CarrierService|int|string $carrier_service, $initiateFor = 'create'): ?CSrvClientInterface
    {
        $srv = CarrierService::resolveInstance($carrier_service);
        return (!empty($srv)) ? $srv->getHandlerClient($initiateFor) : null;
    }


    public static function detectClientByCarrier(Carrier|int|string $carrier, $initiateFor = 'create'): ?CSrvClientInterface
    {
        $cr = Carrier::resolveInstance($carrier);
        return self::detectClientByService($cr->getDefaultService(), $initiateFor);
    }
}
