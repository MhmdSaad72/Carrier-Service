<?php

declare(strict_types=1);

namespace App\Initiators\Barq;

use App\Integrations\Barq\BarqServiceClient;
use App\Models\Carrier;
use App\Models\City;
use App\Models\ServicableArea;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Enums\OptionalRequiredPreventedEnum;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class BarqServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'barq';
    public const SERVICE_SLUG = 'barq_dom_dry_odd';
    public const SEEDER_PATH = self::INITIATOR_PATH . 'Barq/BarqCarrierSeeder.php';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'barq',
            ],
            [
                'carrier' => 'barq',
                'logo' => 'barq.png',
                'user_label_en' => 'Barq',
                'user_label_ar' => 'برق',
            ]
        );

        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('barq/BarqCarrierSeeder.php'), 'queue' => true]
        ];
    }

    public function getBaseCcPrice(): float|null
    {
        return 40;
    }

    public function getBaseCodPrice(): float|null
    {
        return 50;
    }

    public function getIsActive(): bool
    {
        return false;
    }


    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'BARQ Bullet Delivery';
    }

    public function getLabelAr(): string
    {
        return 'برق (توصيل عند الطلب)';
    }

    public function getLabelEn(): string
    {
        return 'BARQ On Demand Delivery';
    }

    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 5)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }

    public function getHandlerClass(): string
    {
        return BarqServiceClient::class;
    }


    public function getRequirements(): ServiceRequirementsSpecs
    {
        return new ServiceRequirementsSpecs(
            OptionalRequiredPreventedEnum::REQUIRED,
            show_dimensions_fields: OptionalRequiredPreventedEnum::PREVENTED,
            multi_consignees_supported: false,
            consignee_address_required: false
        );
    }

    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            features_notes: $this->getFeaturesNotes()
        );
    }
    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs(max_permitted_weight: 15, max_parcels_count: 1);
    }


    public function getFeaturesNotes(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 5)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return $this->getFeaturesNotess($inOutId, $stdTimeId, $stdTempId, $stdWeightId);
    }


    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(true, min_shipments_count: 1, branch_dropoff_available: false);
    }

    /**
     * @return ServiceODAOpts
     */
    public function getODAConfig(): ServiceODAOpts
    {
        return new ServiceODAOpts();
    }

    public function getCoverageType(): string
    {
        return 'servicable_areas_based';
    }


    public function getStatusMappingObject(): array|null
    {

        $arr = [
            'new_order' => 'PLACED',
            'not_ready_for_pickup' => 'PLACED',
            'ready_for_delivery' => 'READY FOR SHIPMENT',
            'picked_up' => 'PICKED UP',
            'in_transit_to_warehouse' => 'PICKED UP',
            'in_warehouse' => 'PROCESSING',
            'processing_at_warehouse' => 'PROCESSING',
            'processing' => 'PROCESSING',
            'delivery_attempt_failed' => 'TRIAL FAILURE',
            'pickup_failed' => 'TRIAL FAILURE',
            'misrouted' => 'TRIAL FAILURE',
            'exception' => 'TRIAL FAILURE',
            'damaged_or_lost' => 'LOST OR DAMAGED',
            'returned' => 'RETURNED',
            'cancelled' => 'CANCELED',
            'completed' => 'DELIVERED',
            'intransit' => 'OUT FOR DELIVERY',
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return true;
    }

    public function getServiceableAreasIds(): array|null
    {
        $barqCarrier = Carrier::resolveInstance('barq');
        return ServicableArea::query()->where('carrier_id', $barqCarrier->id)->pluck('id')->toArray();
    }

    public static function servicable_areas_data(): array
    {
        $barqCarrier = Carrier::resolveInstance('barq');
        return [
            [
                'area_label' => 'Riyadh Coverage Area',
                'area_points' => [
                    [24.8642777, 46.5479137],
                    [24.7950336, 46.5510492],
                    [24.7753878, 46.5227247],
                    [24.7389067, 46.4895932],
                    [24.7302978, 46.5183091],
                    [24.7202017, 46.5409276],
                    [24.6859001, 46.5446976],
                    [24.6765432, 46.4974815],
                    [24.6492409, 46.4571504],
                    [24.5981891, 46.4558033],
                    [24.5455724, 46.4743563],
                    [24.5188614, 46.4894493],
                    [24.4939437, 46.4983652],
                    [24.4821424, 46.5397183],
                    [24.4656499, 46.578988],
                    [24.4678971, 46.6177373],
                    [24.4877524, 46.6924791],
                    [24.5192913, 46.7603879],
                    [24.5303812, 46.7851037],
                    [24.5408424, 46.8209844],
                    [24.4902491, 46.9332677],
                    [24.5195946, 46.9597085],
                    [24.5752944, 46.9050306],
                    [24.6230554, 46.8878644],
                    [24.6742299, 46.946916],
                    [24.7609291, 46.8947309],
                    [24.8100088, 46.9199117],
                    [24.8340031, 46.8963968],
                    [24.8455303, 46.9075519],
                    [24.8916254, 46.8974326],
                    [24.9677516, 46.8589719],
                    [24.9483491, 46.8109162],
                    [24.9674592, 46.7817399],
                    [25.0002609, 46.7724683],
                    [25.0110792, 46.7085885],
                    [24.9559801, 46.6186381],
                    [24.9268731, 46.5650798],
                    [24.8642777, 46.5479137]
                ],
                'fall_back_city_id' => 824,
                'active' => true,
                'carrier_id' => $barqCarrier->id,
                'carrier_service_id' => $barqCarrier->getDefaultService()?->id ?? null,
                'area_screen_shot' => url('images/coverage-areas/riyadh-barq-coverage.jpg')
            ],
            [
                'area_label' => 'Dammam Coverage Area',
                'area_points' => [
                    [26.4526634, 49.9774071],
                    [26.3954769, 49.979467],
                    [26.3911714, 50.0206657],
                    [26.3130294, 50.0412651],
                    [26.2767093, 50.0186058],
                    [26.1855511, 50.033712],
                    [26.0961715, 50.0852104],
                    [26.0517645, 50.1264091],
                    [26.0974048, 50.173101],
                    [26.1411781, 50.186834],
                    [26.1652155, 50.2204796],
                    [26.239146, 50.2300926],
                    [26.4274556, 50.2472588],
                    [26.5380827, 50.2019402],
                    [26.4913864, 50.076284],
                    [26.4526634, 49.9774071]
                ],
                'fall_back_city_id' => City::resolveInstance('Dammam')?->id,
                'active' => true,
                'carrier_id' => $barqCarrier->id,
                'carrier_service_id' => $barqCarrier->getDefaultService()?->id ?? null,
                'area_screen_shot' => url('images/coverage-areas/dammam-barq-coverage.jpg')
            ],
            [
                'area_label' => 'Jazan Coverage Area',
                'area_points' => [
                    [21.8037679, 39.0100813],
                    [21.3938957, 39.1645765],
                    [21.394535, 39.3176985],
                    [21.4654833, 39.3307448],
                    [21.5178734, 39.3204451],
                    [21.5785457, 39.2861128],
                    [21.6398307, 39.2559004],
                    [21.6921578, 39.2538405],
                    [21.7801776, 39.2552138],
                    [21.8483876, 39.2188215],
                    [21.8037679, 39.0100813],
                ],
                'fall_back_city_id' => City::resolveInstance('Jazan')?->id,
                'active' => true,
                'carrier_id' => $barqCarrier->id,
                'carrier_service_id' => $barqCarrier->getDefaultService()?->id ?? null,
                'area_screen_shot' => url('images/coverage-areas/jeddah-barq-coverage.jpg')
            ],
        ];
    }


    public function getServiceConfig(): ?array
    {
        return self::serviceConfig();
    }

    public static function serviceConfig()
    {
        return [
            'credentials' => [
                "email" => env('BARQ_EMAIL', 'karimedrees@storagestation.net'),
                "password" => env('BARQ_PASSWORD', '2014093a'),
            ],
            'base_url' => env('BARQ_BASE_URL', 'https://staging.barqfleet.com/'),
            'login_url' => 'merchants/login',
            'v' => 'api/v1/',
            'create_awb_url' => 'merchants/orders',
            'order_details' => 'merchants/orders/{order_id}',
            'tracking_url' => 'merchants/orders/{order_id}/tracking',
            'price_for_distance' => 'merchants/distance',
            'available_cities' => 'merchants/cities',
            'active_cities' => 'merchants/cities/active_cities',
            'create_hub' => 'merchants/hubs/update_hub',
            'airwaybill_url' => 'merchants/orders/airwaybill/{order_id}',
            'token_cache_key' => 'BARQ_Token_Store',
        ];
    }
}
