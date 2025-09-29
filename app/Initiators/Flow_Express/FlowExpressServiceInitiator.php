<?php

declare(strict_types=1);

namespace App\Initiators\Flow_Express;

use App\Integrations\Flow_Express\FlowExpressServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class FlowExpressServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'flow_express';
    public const SERVICE_SLUG = 'flow_express_dom_dry_std_dlv';
    // public const SEEDER_PATH = self::INITIATOR_PATH . 'Flow_Express/FlowExpressSeeder.php';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::query()->updateOrCreate(
            [
                'carrier' => 'flow_express',
            ],
            [
                'carrier' => 'flow_express',
                'logo' => 'flow_express.png',
                'user_label_en' => 'Flow Express',
                'user_label_ar' => 'فلو اكسبرس',
            ]
        );
        parent::__construct($carrierObj, $attributes);
    }

    public function seedDefaultPlanPricing(): array
    {
        return [
            'on_update' => false,
            'on_create' => false,
            'cc_discount_ratio' => 54,
            'cod_discount_ratio' => 45,
            'default' => $this->getIsDefault()
        ];
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('flow_express/FlowExpressSeeder.php'), 'queue' => true],
        ];
    }


    public function getLogo(): string
    {
        return "flow_express.png";
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Flow Express Standard';
    }

    public function getLabelAr(): string
    {
        return 'فلو اكسبرس شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'Flow Express Standard';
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
        return FlowExpressServiceClient::class;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            features_notes: $this->getFeaturesNotes()
        );
    }

    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs(std_weight_limit: 10, max_parcels_count: 6);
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
            'shelved' => 'READY FOR SHIPMENT',
            'Shelved' => 'READY FOR SHIPMENT',
            'Soft Data' => 'READY FOR SHIPMENT',
            'pickup_awaited' => 'READY FOR SHIPMENT',
            'Pickup Awaited' => 'READY FOR SHIPMENT',
            'inscan_at_hub' => 'READY FOR SHIPMENT',
            'Inscan at Hub' => 'READY FOR SHIPMENT',
            'intransittohub' => 'READY FOR SHIPMENT',
            'softdata_upload' => 'READY FOR SHIPMENT',
            'assigned_courier_partner' => 'READY FOR SHIPMENT',
            'reachedathub' => 'READY FOR SHIPMENT',
            'Reachedathub' => 'READY FOR SHIPMENT',
            'READY FOR SHIPMENT' => 'READY FOR SHIPMENT',
            // picked up
            'pickup_completed' => 'PICKED UP',
            'Picked up' => 'PICKED UP',
            'Pickup Scheduled' => 'PICKED UP',
            'pickup_scheduled' => 'PICKED UP',
            'PICKED UP' => 'PICKED UP',
            // OUT FOR DELIVERY
            'Out for Delivery' => 'OUT FOR DELIVERY',
            'out_for_delivery' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            // DELIVERED
            'delivered' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            // RETURN PROCESS STARTED
            'rto' => 'RETURN PROCESS STARTED',
            'RETURN PROCESS STARTED' => 'RETURN PROCESS STARTED',
            // DELIVERY FAILURE
            'attempted' => 'DELIVERY FAILURE',
            'Attempted' => 'DELIVERY FAILURE',
            'OnHold' => 'DELIVERY FAILURE',
            'on_hold' => 'DELIVERY FAILURE',
            'DELIVERY FAILURE' => 'DELIVERY FAILURE',
            // CANCELLED
            'cancelled' => 'CANCELED',
            'CANCELED' => 'CANCELED',
            // TRIAL FAILURE
            'rescheduled' => 'TRIAL FAILURE',
            'TRIAL FAILURE' => 'TRIAL FAILURE',
            // RETURNED
            'rto_delivered' => 'RETURNED',
            'RTO delivered' => 'RETURNED',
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
            'base_url' => env('FLOW_EXPRESS_BASE_URL'),
            "api_key" =>  env('FLOW_EXPRESS_API_KEY'),
            'customer_code' => env('FLOW_EXPRESS_CUSTOMER_CODE'),
            'create_awb_url' => 'softdata',
            'tracking_url' => 'track?reference_number={tracking_number}',
            'airwaybill_url' => 'shippinglabel/stream?reference_number={tracking_number}',
        ];
    }
}
