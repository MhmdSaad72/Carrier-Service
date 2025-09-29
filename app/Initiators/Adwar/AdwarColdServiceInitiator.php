<?php

declare(strict_types=1);

namespace App\Initiators\Adwar;

use App\Integrations\Adwar\AdwarServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class AdwarColdServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = false;
    public const CARRIER_NAME = 'adwar';
    public const SERVICE_SLUG = 'adwar_cold_standard';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Adwar Cold';
    }

    public function getLabelAr(): string
    {
        return 'أدوار شحن مبرد';
    }

    public function getLabelEn(): string
    {
        return 'Adwar Cold';
    }

    public function getIsActive(): bool
    {
        return false;
    }



    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 7)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }

    public function getHandlerClass(): string
    {
        return AdwarServiceClient::class;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes();
    }

    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts();
    }

    /**
     * @return ServiceODAOpts
     */
    public function getODAConfig(): ServiceODAOpts
    {
        return new ServiceODAOpts();
    }


    public function getStatusMappingObject(): array|null
    {
        $arr = [
            // OUT FOR DELIVERY
            'PICK UP' => 'OUT FOR DELIVERY',
            'PICKUP' => 'OUT FOR DELIVERY',
            'PICKUP SCAN' => 'OUT FOR DELIVERY',
            'PICKUP PARCEL SCAN' => 'OUT FOR DELIVERY',
            'STATION SENDING' => 'OUT FOR DELIVERY',
            'STATION ARRIVAL' => 'OUT FOR DELIVERY',
            'DELIVERY SCAN' => 'OUT FOR DELIVERY',
            'DELIVERY PARCEL SCAN' => 'OUT FOR DELIVERY',
            // TRIAL FAILURE
            'ABNORMAL SCAN' => 'TRIAL FAILURE',
            'ABNORMAL PARCEL SCAN' => 'TRIAL FAILURE'
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return false;
    }

    public function getServiceConfig(): array
    {
        return [
            'create_awb_url' => 'https://app.sky-sa.net/bolesa/adwarcold/generate',
            'tracking_url' => 'https://app.sky-sa.net/api/track-shipment?tracking_number={tracking_number}',
        ];
    }
}
