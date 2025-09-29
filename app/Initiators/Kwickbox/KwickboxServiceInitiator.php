<?php

declare(strict_types=1);

namespace App\Initiators\Kwickbox;

use App\Integrations\Kwickbox\KwickboxServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class KwickboxServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'kwickbox';
    public const SERVICE_SLUG = 'kwickbox_dom_dry_stddlv_stdwt';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('kwickbox/KwickboxCitiesDataSeeder.php'), 'queue' => true],
        ];
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Kwickbox Standard';
    }

    public function getLabelAr(): string
    {
        return 'كويك بوكس شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'KwickBox Standard';
    }

    public function getBaseCcPrice(): float|null
    {
        return 45;
    }

    public function getBaseCodPrice(): float|null
    {
        return 55;
    }

    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }

    public function getHandlerClass(): string
    {
        return KwickboxServiceClient::class;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            features_notes: $this->getFeaturesNotes()
        );
    }

    public function getFeaturesNotes(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return $this->getFeaturesNotess($inOutId, $stdTimeId, $stdTempId, $stdWeightId);
    }


    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(available: true, branch_dropoff_available: false);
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
            // READY FOR SHIPMENT
            'Created' => 'READY FOR SHIPMENT',
            'AssignedForPickup' => 'READY FOR SHIPMENT',
            'ReadyForPickup' => 'READY FOR SHIPMENT',
            // OUT FOR DELIVERY
            'ReceivedInTransit' => 'OUT FOR DELIVERY',
            'ContainerSealed' => 'OUT FOR DELIVERY',
            'Stored' => 'OUT FOR DELIVERY',
            'Received' => 'OUT FOR DELIVERY',
            'PickedUp' => 'OUT FOR DELIVERY',
            'OutForDelivery' => 'OUT FOR DELIVERY',
            'AssignedForDelivery' => 'OUT FOR DELIVERY',
            'OnHold' => 'OUT FOR DELIVERY',
            // DELIVERY FAILURE
            'FailedDelivery' => 'DELIVERY FAILURE',
            'AssignedForTransfer' => 'DELIVERY FAILURE',
            // TRIAL FAILURE
            'try' => 'TRIAL FAILURE',
            'trial' => 'TRIAL FAILURE',
            'rejected' => 'TRIAL FAILURE',
            // CANCELED
            'canceled' => 'CANCELED',
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    /**
     * @return bool
     */
    public function getIsDefault(): bool
    {
        return true;
    }

    public function getServiceConfig(): array
    {
        return [
            'create_awb_url' => 'https://app.sky-sa.net/bolesa/kwickbox/generate',
            'tracking_url' => 'https://system.kwick-box.com/api/external/track',
            'api_key_name' => 'ApiKey',
            'api_key_val' => '2fdb02e3cfb3469b820ef95847210dee'
        ];
    }
}
