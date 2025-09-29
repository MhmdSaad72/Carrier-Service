<?php

declare(strict_types=1);

namespace App\Initiators\Naqel;

use App\Integrations\Naqel\NaqelServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class NaqelServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'naqel';
    public const SERVICE_SLUG = 'naqel_dom_dry_std_dlv';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'naqel',
            ],
            [
                'carrier' => 'naqel',
                'logo' => 'naqel.png',
                'user_label_en' => 'Naqel',
                'user_label_ar' => 'ناقل',
            ]
        );
        parent::__construct($carrierObj, $attributes);
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('naqel/NaqelSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "naqel.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Naqel Standard';
    }

    public function getLabelAr(): string
    {
        return 'ناقل شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'Naqel Standard';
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
        return NaqelServiceClient::class;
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
            0 => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            1 => 'PICKED UP',
            3 => 'PICKED UP',
            4 => 'PICKED UP',
            24 => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            5 => 'OUT FOR DELIVERY',
            55 => 'OUT FOR DELIVERY',
            84 => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            7 => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            9 => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            6 => 'DELIVERY FAILURE',
            61 => 'DELIVERY FAILURE',
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            47 => 'CANCELED',
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            81 => 'TRIAL FAILURE',
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            58 => 'RETURNED',
            51 => 'RETURNED',
            52 => 'RETURNED',
            65 => 'RETURNED',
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

    public static function serviceConfig()
    {
        return [
            "WSDL_URL" => env('NAQEL_WSDL_URL'),
            'CLIENT_ID' => env('NAQEL_CLIENT_ID'),
            'PASSWORD' => env('NAQEL_PASSWORD'),
            'VERSION' => env('NAQEL_VERSION'),
            'LoadType' => env('NAQEL_LOAD_TYPE'),
            'returnLoadType' => env('NAQEL_RETURN_LOAD_TYPE')
        ];
    }

    public function getServiceConfig(): array
    {
        return self::serviceConfig();
    }
}
