<?php

declare(strict_types=1);

namespace App\Initiators\Aymakan;

use App\Integrations\Aymakan\AymakanServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class AymakanServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'aymakan';
    public const SERVICE_SLUG = 'aymakan_dom_dry_std_dlv';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function seedDefaultPlanPricing(): array
    {
        return [
            'on_update' => false,
            'on_create' => false,
            'cc_discount_ratio' => 48.88,
            'cod_discount_ratio' => 49.1,
            'default' => $this->getIsDefault()
        ];
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('aymakan/AyMakanSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "aymakan.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Aymakan Standard';
    }

    public function getLabelAr(): string
    {
        return 'أى مكان شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'Aymakan Standard';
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
        return AymakanServiceClient::class;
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
            'AY-0001' => 'READY FOR SHIPMENT',
            'AY-0032' => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            'AY-0002' => 'PICKED UP',
            'AY-0003' => 'PICKED UP',
            'AY-0012' => 'PICKED UP',
            'AY-0026' => 'PICKED UP',
            'AY-0027' => 'PICKED UP',
            'AY-0030' => 'PICKED UP',
            'AY-0034' => 'PICKED UP',
            'AY-0067' => 'PICKED UP',
            'AY-0068' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            'AY-0004' => 'OUT FOR DELIVERY',
            'AY-0095' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            'AY-0005' => 'DELIVERED',
            'AY-22' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            'AY-0028' => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            'AY-0006' => 'DELIVERY FAILURE',
            'AY-0017' => 'DELIVERY FAILURE',
            'AY-0053' => 'DELIVERY FAILURE',
            'AY-0041' => 'DELIVERY FAILURE',
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            'AY-0014' => 'CANCELED',
            'AY-0029' => 'CANCELED',
            'AY-0007' => 'CANCELED',
            'AY-0011' => 'CANCELED',
            'AY-0051' => 'CANCELED',
            'AY-0045' => 'CANCELED',
            'AY-0091' => 'CANCELED',
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            'AY-103' => 'TRIAL FAILURE',
            'AY-102' => 'TRIAL FAILURE',
            'AY-104' => 'TRIAL FAILURE',
            'AY-24' => 'TRIAL FAILURE',
            'AY-0025' => 'TRIAL FAILURE',
            'AY-0031' => 'TRIAL FAILURE',
            'AY-0036' => 'TRIAL FAILURE',
            'AY-0037' => 'TRIAL FAILURE',
            'AY-0085' => 'TRIAL FAILURE',
            'AY-0013' => 'TRIAL FAILURE',
            'AY-0054' => 'TRIAL FAILURE',
            'AY-0052' => 'TRIAL FAILURE',
            'AY-0043' => 'TRIAL FAILURE',
            'AY-0058' => 'TRIAL FAILURE',
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            'AY-0008' => 'RETURNED',
            'AY-0084' => 'RETURNED',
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
        return self::serviceConfig();
    }

    public static function serviceConfig(): array
    {
        return [
            'credentials' => [
                'email' => env('AYMAKAN_EMAIL'),
                'password' => env('AYMAKAN_PASSWORD'),
            ],
            'base_url' => env('AYMAKAN_BASE_URL'),
            'login_url' => 'login',
            'v' => 'v2/',
            'create_awb_url' => 'shipping/create',
            'tracking_url' => 'shipping/track/{trackingIds}',
            'cities' => 'cities',
            'pickup_url' => 'pickup_request/create',
            'time_slot_url' => 'time_slots/{pickupDate}'
        ];
    }
}
