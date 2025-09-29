<?php

declare(strict_types=1);

namespace App\Initiators\Artz;

use App\Integrations\Artz\ArtzServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class ArtzServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'artz';
    public const SERVICE_SLUG = 'artz_dom_cold_std_dlv';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'artz',
            ],
            [
                'carrier' => 'artz',
                'logo' => 'artz.png',
                'user_label_en' => 'Artz',
                'user_label_ar' => 'أرتز',
            ]
        );
        parent::__construct($carrierObj, $attributes);
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('artz/ArtzSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "artz.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Artz Cold';
    }

    public function getLabelAr(): string
    {
        return 'أرتز شحن مبرد';
    }

    public function getLabelEn(): string
    {
        return 'Artz Cold';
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
        return ArtzServiceClient::class;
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
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 7)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return $this->getFeaturesNotess($inOutId, $stdTimeId, $stdTempId, $stdWeightId);
    }


    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(available: true, pickup_creation_available: true, branch_dropoff_available: false);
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
            'PENDING' => 'READY FOR SHIPMENT',
            'PENDING_CUSTOMER_CARE_APPROVAL' => 'READY FOR SHIPMENT',
            'APPROVED_BY_CUSTOMER_CARE_AND_WAITING_FOR_DISPATCHER' => 'READY FOR SHIPMENT',
            'ASSIGNED_TO_DRIVER_AND_PENDING_APPROVAL' => 'READY FOR SHIPMENT',
            'REJECTED_BY_DRIVER_AND_PENDING_MANGEMENT' => 'READY FOR SHIPMENT',
            'ACCEPTED_BY_DRIVER_AND_PENDING_PICKUP' => 'READY FOR SHIPMENT',
            'SCANNED_BY_HANDLER_AND_UNLOADED' => 'READY FOR SHIPMENT',
            'MOVED_TO_SHELF_AND_OUT_OF_HANDLER_CUSTODY' => 'READY FOR SHIPMENT',
            'POSTPONED_DELIVERY' => 'READY FOR SHIPMENT',
            'OPENED_ISSUE_AND_WAITING_FOR_MANAGEMENT' => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            'SCANNED_BY_DRIVER_AND_IN_CAR' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            'TRANSFERRED_OUT' => 'OUT FOR DELIVERY',
            'IN_TRANSIT' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            'DELIVERED_TO_RECIPIENT' => 'DELIVERED',
            'COMPLETED' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            'PARTIALLY_DELIVERED' => 'DELIVERY FAILURE',
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            'RETURNED_BY_RECIPIENT' => 'RETURNED',
            'SWAPPED' => 'RETURNED',
            'BROUGHT' => 'RETURNED',
            'RETURNED' => 'RETURNED',
            'DELIVERED_TO_SENDER' => 'RETURNED',
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return true;
    }

    public static function serviceConfig()
    {
        return [
            'base_url' => env('ARTZ_BASE_URL'),
            'api_key' => env('ARTZ_API_KEY'),
            'company-id' => env('ARTZ_COMPANY_ID'),
            'email' => env('ARTZ_EMAIL'),
            'password' => env('ARTZ_PASSWORD'),
            'get-cities' => '/addresses/villages',
            'create-shipment' => '/ship/request/by-email',
        ];
    }

    public function getServiceConfig(): array
    {
        return self::serviceConfig();
    }
}
