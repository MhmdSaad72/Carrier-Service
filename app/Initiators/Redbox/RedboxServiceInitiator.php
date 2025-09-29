<?php

declare(strict_types=1);

namespace App\Initiators\Redbox;

use App\Integrations\Redbox\RedboxServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class RedboxServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'redbox';
    public const SERVICE_SLUG = 'redbox_dom_dry_std_dlv';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'redbox',
            ],
            [
                'carrier' => 'redbox',
                'logo' => 'redbox.png',
                'user_label_en' => 'Redbox',
                'user_label_ar' => 'ردبوكس',
            ]
        );
        parent::__construct($carrierObj, $attributes);
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('redbox/RedboxSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "redbox.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Redbox Standard';
    }

    public function getLabelAr(): string
    {
        return 'ردبوكس شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'Redbox Standard';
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
        return RedboxServiceClient::class;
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
        return new ServicePickupOpts(available: true, pickup_creation_available: true);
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
            'Processing' => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            'In-Transit' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            'Deposited' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            'Delivered' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            'R-Deposited' => 'RETURN PROCESS STARTED',
            'In-Transit-R' => 'RETURN PROCESS STARTED',
            'R-Waiting' => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            'Not-Delivered' => 'DELIVERY FAILURE',
            'Expired' => 'DELIVERY FAILURE',
            'In-Transit-Ex' => 'DELIVERY FAILURE',
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            'Canceled' => 'CANCELED',
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            'Not-Deposited' => 'TRIAL FAILURE',
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            'Returned' => 'RETURNED',
            'RETURNED' => 'RETURNED',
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
            'base_url' => env('REDBOX_BASE_URL'),
            'api_token' => env('REDBOX_TOKEN'),
            'create_awb_url' => 'v3/shipments',
            'return_url' => 'v3/shipments/returns',
            'tracking_url' => 'v3/shipments/{tracking_number}/activities',
            'cities_url' => 'v3/countries/{country_code}/cities',
            'create_webhook_url' => 'v3/webhooks',
            'points_by_city_url' => 'v3/cities/{city_code}/points',
            'original_id' => env('REDBOX_ORIGINAL_ID')
        ];
    }

    public function getServiceConfig(): array
    {
        return self::serviceConfig();
    }

    public function getAvDeliveryLocations(): array
    {
        return ['home', 'branch'];
    }
}
