<?php

declare(strict_types=1);

namespace App\Initiators\JTExpress;

use App\Integrations\JTExpress\JTExpressServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class JTExpressServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'jt_express';
    public const SERVICE_SLUG = 'jt_express_dom_dry_std_dlv';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('jt_express/JTExpressSeeder.php'), 'queue' => true],
        ];
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }


    public function getName(): string
    {
        return 'J&T Express Standard';
    }

    public function getLabelAr(): string
    {
        return 'جى تى اكسبريس شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'J&T Express Standard';
    }

    public function getBaseCcPrice(): float|null
    {
        return 41;
    }

    public function getBaseCodPrice(): float|null
    {
        return 46;
    }


    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }
    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs(5, 1, 2.3, 120,  5);
    }


    public function getIsReturnService(): bool
    {
        return true;
    }


    public function getHandlerClass(): string
    {
        return JTExpressServiceClient::class;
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
            // DELIVERED
            'sign scan' => 'DELIVERED',
            'the parcel has been signed by [receiver signed]' => 'DELIVERED',
            'receiver signed' => 'DELIVERED',
            // OUT FOR DELIVERY
            'PICK UP' => 'OUT FOR DELIVERY',
            'PICKUP' => 'OUT FOR DELIVERY',
            'PICKUP SCAN' => 'OUT FOR DELIVERY',
            'PICKUP PARCEL SCAN' => 'OUT FOR DELIVERY',
            'STATION SENDING' => 'OUT FOR DELIVERY',
            'STATION ARRIVAL' => 'OUT FOR DELIVERY',
            'DELIVERY SCAN' => 'OUT FOR DELIVERY',
            'DELIVERY PARCEL SCAN' => 'OUT FOR DELIVERY',
            'DC ARRIVAL' => 'OUT FOR DELIVERY',
            'SENDING SCAN' => 'OUT FOR DELIVERY',
            // TRIAL FAILURE
            'ABNORMAL SCAN' => 'TRIAL FAILURE',
            'ABNORMAL PARCEL SCAN' => 'TRIAL FAILURE',
            // RETURNED
            'Returned signed' => 'RETURNED',
            'Returned parcel scan' => 'RETURNED',
            'Returned' => 'RETURNED',
            'returned to the sender' => 'RETURNED',
            // CANCELED
            'canceled' => 'CANCELED'
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return true;
    }

    public function getServiceConfig(): ?array
    {
        return [
            'base_url' => env('JT_EXPRESS_BASE_URL'),
            'apiAccount' => env('JT_EXPRESS_API_ACCOUNT'),
            'customerCode' => env('JT_EXPRESS_CUSTOMER_CODE'),
            'password' => env('JT_EXPRESS_CUSTOMER_PASSWORD'),
            'privateKey' => env('JT_EXPRESS_PRIVATE_KEY'),
            'create_awb_url' => 'order/addOrder',
            'tracking_url' => 'logistics/trace',
            'label_url' => 'order/printOrder'
        ];
    }
}
