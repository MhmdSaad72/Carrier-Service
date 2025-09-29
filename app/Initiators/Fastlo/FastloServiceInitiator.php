<?php

declare(strict_types=1);

namespace App\Initiators\Fastlo;

use App\Integrations\Fastlo\FastloServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class FastloServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'fastlo';
    public const SERVICE_SLUG = 'fastlo_dom_dry_std_dlv';
    // public const SEEDER_PATH = self::INITIATOR_PATH . 'Fastlo/FastloSeeder.php';


    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'fastlo',
            ],
            [
                'carrier' => 'fastlo',
                'logo' => 'fastlo.png',
                'user_label_en' => 'Fastlo',
                'user_label_ar' => 'فاستلو',
            ]
        );
        parent::__construct($carrierObj, $attributes);
    }

    public function seedDefaultPlanPricing(): array
    {
        return [
            'on_update' => false,
            'on_create' => false,
            'cc_discount_ratio' => 44.44,
            'cod_discount_ratio' => 36.36,
            'default' => $this->getIsDefault()
        ];
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('fastlo/FastloSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "fastlo.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Fastlo Standard';
    }

    public function getLabelAr(): string
    {
        return ' فاستلو شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'Fastlo Standard';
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
        return FastloServiceClient::class;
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
        return new ServicePickupOpts(true, 0, 1, true, branch_dropoff_available: false);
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
            '10' => 'READY FOR SHIPMENT',
            '20' => 'READY FOR SHIPMENT',
            'new' => 'READY FOR SHIPMENT',
            'pickup in progress' => 'READY FOR SHIPMENT',
            'information received' => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            '30' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            '50' => 'OUT FOR DELIVERY',
            '60' => 'OUT FOR DELIVERY',
            '90' => 'OUT FOR DELIVERY',
            '40' => 'OUT FOR DELIVERY',
            'shipping in progress' => 'OUT FOR DELIVERY',
            'delivery in progress' => 'OUT FOR DELIVERY',
            'dispatched' => 'OUT FOR DELIVERY',
            'in distribution center' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            '100' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            '65' => 'RETURN PROCESS STARTED',
            'return process started' => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            '70' => 'CANCELED',
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            '80' => 'RETURNED',
            'RETURNED' => 'RETURNED'
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return true;
    }

    public function getServiceConfig(): array
    {
        return [
            "api_key" => env('FASTLO_API_KEY'),
            'base_url' => env('FASTLO_BASE_URL'),
            'v' => 'api/v1/',
            'create_awb_url' => 'add_shipment',
            'tracking_url' => 'read_shipment',
            'airwaybill_url' => 'labels',
            'return_awb_url' => 'return_shipment',
            'pickup_cities' => 'pickup_cities',
            'cod_cities' => 'cod_cities',
        ];
    }
}
