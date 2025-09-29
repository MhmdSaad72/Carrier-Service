<?php

declare(strict_types=1);

namespace App\Initiators\Smsa;

use App\Initiators\Smsa\Seeders\SMSAPalletSeeder;
use App\Integrations\Smsa\SmsaServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class SmsaPalletServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'smsa';
    public const SERVICE_SLUG = 'smsa_dom_dry_stddlv_hvywt';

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
            'cc_discount_ratio' => 22,
            'cod_discount_ratio' => 12,
            'default' => $this->getIsDefault()
        ];
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('smsa/SMSAPalletSeeder.php'), 'queue' => true],
        ];
    }


    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getLogo(): string
    {
        return 'smsa_pallet.png';
    }


    public function getName(): string
    {
        return 'Smsa Freight Palletized';
    }

    public function getLabelAr(): string
    {
        return 'سمسا للبضائع على منصات التحميل';
    }

    public function getLabelEn(): string
    {
        return 'Smsa Freight Palletized';
    }

    public function getBaseCcPrice(): float|null
    {
        return 100;
    }

    public function getBaseCodPrice(): float|null
    {
        return 100;
    }

    public function getCodAvailable(): bool
    {
        return false;
    }


    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 9)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }

    public function getHandlerClass(): string
    {
        return SmsaServiceClient::class;
    }

    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            features_notes: $this->getFeaturesNotes()
        );
    }

    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs(std_weight_limit: 68, max_permitted_weight: 99999);
    }

    public function getFeaturesNotes(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 9)->first()->id;

        return $this->getFeaturesNotess($inOutId, $stdTimeId, $stdTempId, $stdWeightId);
    }


    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(true, branch_dropoff_available: false);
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
            'DATA RECEIVED' => 'READY FOR SHIPMENT',
            'DL' => 'DELIVERED',
            'DELIVERED' => 'DELIVERED',
            'Delivered' => 'DELIVERED',
            // DELIVERY FAILURE
            'DEX14' => 'DELIVERY FAILURE',
            'DEX07-8' => 'DELIVERY FAILURE',
            'RETURN PROCESS STARTED' => 'DELIVERY FAILURE',
            'SHIPMENT REFUSE BY RECIPIENT' => 'DELIVERY FAILURE',
            'RTI' => 'DELIVERY FAILURE',
            // out for delivery
            'HIP' => 'OUT FOR DELIVERY',
            'HOP' => 'OUT FOR DELIVERY',
            'AF' => 'OUT FOR DELIVERY',
            'OD' => 'OUT FOR DELIVERY',
            'SOP' => 'OUT FOR DELIVERY',
            'RTOPS' => 'OUT FOR DELIVERY',
            'PU' => 'OUT FOR DELIVERY',
            'OUT FOR DELIVERY' => 'OUT FOR DELIVERY',
            'DEPARTED HUB FACILITY' => 'OUT FOR DELIVERY',
            'ARRIVED HUB FACILITY' => 'OUT FOR DELIVERY',
            'AT SMSA RETAIL CENTER' => 'OUT FOR DELIVERY',
            'DEPARTED FROM ORIGIN' => 'OUT FOR DELIVERY',
            'DEPARTED FORM ORIGIN' => 'OUT FOR DELIVERY',
            'COLLECTED FROM RETAIL' => 'OUT FOR DELIVERY',
            'PICKED UP' => 'OUT FOR DELIVERY',
            'AT SMSA FACILITY' => 'OUT FOR DELIVERY',
            // TRIAL FAILURE
            'DEX03-1' => 'TRIAL FAILURE',
            'DEX03-10' => 'TRIAL FAILURE',
            'DEX03-2' => 'TRIAL FAILURE',
            'DEX29' => 'TRIAL FAILURE',
            'DEX03-4' => 'TRIAL FAILURE',
            'DEX17' => 'TRIAL FAILURE',
            'SMS' => 'TRIAL FAILURE',
            'CONSIGNEE MOBILE OFF' => 'TRIAL FAILURE',
            'CONSIGNEE NO RESPONSE' => 'TRIAL FAILURE',
            'AWAITING CONSIGNEE FOR COLLECTION' => 'TRIAL FAILURE',
            'FUTURE DELIVERY REQUEST' => 'TRIAL FAILURE',
            'INCORRECT DELIVERY ADDRESS' => 'TRIAL FAILURE',
            'CONTACT NO. NOT BELONGS TO CONSIGNEE' => 'TRIAL FAILURE',
            // RETURNED
            'RTS' => 'RETURNED',
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return false;
    }

    public function getServiceConfig(): array
    {
        return self::serviceConfig();
    }

    public static function serviceConfig(): ?array
    {

        return [
            'base_url' => env('SMSA_PALLET_BASE_URL'),
            'create_awb_url' => '/api/Shipments',
            'awb_label' => 'api/Shipments/pdfs/{awb_no}',
            'tracking_url' => '/api/track/single/{tracking_number}',
            'api_key_name' => 'ApiKey',
            'api_key_val' => env('SMSA_PALLET_API_KEY'),
            'service_code' => env('SMSA_PALLET_SERVICE_CODE'),
            'WSDL_CREATE_ENABLED' => false,
        ];
    }

    public function getBranchesOpts(): ?ServiceBranchesOpts
    {
        return new ServiceBranchesOpts(format: 'relation_by_service', stored_in_drop_off_branches: false);
    }
}
