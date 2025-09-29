<?php

declare(strict_types=1);

namespace App\Initiators\Thirdmile;

use App\Integrations\Shipox\ShipoxServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class ThirdmileServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'third_mile';
    public const SERVICE_SLUG = 'third_mile_dom_dry_stddlv_stdwt';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('thirdmile/ThirdMileSeeder.php'), 'queue' => true],
        ];
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return '3RDMILE Standard';
    }

    public function getLabelAr(): string
    {
        return 'ثيرد مايل شحن عادي';
    }

    public function getLabelEn(): string
    {
        return '3RD MILE Standard';
    }

    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }


    public function getIsReturnService(): bool
    {
        return true;
    }


    public function getHandlerClass(): string
    {
        return ShipoxServiceClient::class;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            pickup_notes: $this->getPickupNotes(),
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
        return new ServicePickupOpts(true);
    }

    /**
     * @return ServiceODAOpts
     */
    public function getODAConfig(): ServiceODAOpts
    {
        return new ServiceODAOpts();
    }


    private function getPickupNotes(): array
    {
        return [
            'التقاط الشحنات من الساعة التاسعة صباحاً وحتى الخامسة مساءً',
            'ليست كل المدن مدعومة بخدمة التقاط الشحنات',
            'التقاط الشحنات متاح فقط من المدن التالية (الرياض ، الظهران ، الخبر ، الدمام)'
        ];
    }

    /**
     * @return bool
     */
    public function getIsDefault(): bool
    {
        return true;
    }

    public function getStatusMappingObject(): array|null
    {
        $arr = [
            // READY FOR SHIPMENT
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            'created' => 'READY FOR SHIPMENT',
            'assigned' => 'READY FOR SHIPMENT',
            'assign_pending' => 'READY FOR SHIPMENT',
            // picked up
            'picked_up' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            'on_delivery' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // RETURN PROCESS STARTED
            'to_return' => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // return
            'returned' => 'RETURNED',
            'RETURNED' => 'RETURNED',
            // delivered
            'delivered' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // CANCELED
            'canceled' => 'CANCELED',
            'CANCELED' => 'CANCELED',
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getServiceConfig(): array
    {
        return [
            'credentials' => [
                'username' => env('SHIPOX_USERNAME'),
                'password' => env('SHIPOX_PASSWORD'),
            ],
            'base_url' => env('SHIPOX_BASE_URL'),
            'login_url' => 'customer/authenticate',
            'v' => 'api/v1/',
            'v2' => 'api/v2/',
            'create_awb_url' => 'customer/order',
            'tracking_url' => 'public/order/{order_number}/history_items',
            'cities' => 'customer/cities/{country_id}',
            'service_types' => 'service_types',
            'packages_prices' => 'customer/packages/prices/starting_from',
            "awb_label" => 'customer/orders/airwaybill_mini?{ids}',
            'order_details' => 'admin/order/{id}'
        ];
    }
}
