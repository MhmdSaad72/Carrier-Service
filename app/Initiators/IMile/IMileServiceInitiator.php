<?php

declare(strict_types=1);

namespace App\Initiators\IMile;

use App\Integrations\IMile\IMileServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class IMileServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'imile';
    public const SERVICE_SLUG = 'imile_dom_dry_std_dlv';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'imile',
            ],
            [
                'carrier' => 'imile',
                'logo' => 'imile.png',
                'user_label_en' => 'IMile',
                'user_label_ar' => 'اي مايل',
            ]
        );
        parent::__construct($carrierObj, $attributes);
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('imile/IMileSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "imile.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'IMile Standard';
    }

    public function getLabelAr(): string
    {
        return ' اي مايل شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'IMile Standard';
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
        return IMileServiceClient::class;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            features_notes: $this->getFeaturesNotes()
        );
    }

    public function getFeaturesNotes(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('category', 'domestic')->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('category', 'std_dlv')->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('category', 'dry')->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('category', 'std_weight')->first()->id;

        return $this->getFeaturesNotess($inOutId, $stdTimeId, $stdTempId, $stdWeightId);
    }


    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(true, 0, 1, false, branch_dropoff_available: false);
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
            'SubmitOrder' => 'READY FOR SHIPMENT',
            'AssignPickup' => 'READY FOR SHIPMENT',
            'SCH' => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            'PickUpOrder' => 'PICKED UP',
            'RecevieOrder' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            'OFD' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            'Delivered' => 'DELIVERED',
            'AbnormalDelivered' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            'ReturnShipping' => 'RETURN PROCESS STARTED',
            'ReturnArrive' => 'RETURN PROCESS STARTED',
            'RTC' => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            'cs_schedule_failed_no_answer' => 'DELIVERY FAILURE',
            'ReturnFailed' => 'DELIVERY FAILURE',
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            'CancelOrder' => 'CANCELED',
            'CancelAssignPickup' => 'CANCELED',
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            'Abandon' => 'TRIAL FAILURE',
            'AbnormalDelivered' => 'TRIAL FAILURE',
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            'ReturnSuccess' => 'RETURNED',
            'BTD' => 'RETURNED',
            'ReturnFailed' => 'RETURNED',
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
            'credentials' => [
                "customerId" => env('IMILE_CUSTOMER_ID'),
                "sign" => env('IMILE_SIGN'),
                "signMethod" => env('IMILE_SIGN_METHOD'),
                "format" => "json",
                "version" => env('IMILE_VERSION'),
                "timeZone" => env('IMILE_TIME_ZONE'),
                "param" => [
                    "grantType" => env('IMILE_GRANT_TYPE')
                ]
            ],
            'base_url' => env('IMILE_BASE_URL'),
            'login_url' => 'auth/accessToken/grant',
            'create_order_v1' => 'client/order/createOrder',
            'create_order_v2' => 'client/order/v2/createOrder',
            'create_b2c_order' => 'client/order/createB2cOrder',
            'airwaybill_url' => 'client/order/batchRePrintOrder',
            'tracking_url' => 'client/track/getOne'
        ];
    }
}
