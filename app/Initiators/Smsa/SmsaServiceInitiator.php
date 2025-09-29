<?php

declare(strict_types=1);

namespace App\Initiators\Smsa;

use App\Initiators\Smsa\Seeders\SmsaExpressSeeder;
use App\Integrations\Smsa\SmsaServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class SmsaServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'smsa';
    public const SERVICE_SLUG = 'smsa_dom_dry_stddlv_stdwt';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('smsa/SmsaExpressSeeder.php'), 'queue' => true]
        ];
    }


    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }


    public function getName(): string
    {
        return 'SMSA Standard';
    }

    public function getLabelAr(): string
    {
        return 'سمسا شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'SMSA Standard';
    }

    public function getIsReturnService(): bool
    {
        return true;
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
        return SmsaServiceClient::class;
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
        return new ServicePickupOpts();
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
            // DELIVERED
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
            'ADV' => 'OUT FOR DELIVERY',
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
            'VEX03-2' => 'TRIAL FAILURE',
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
            'RETURNED' => 'RETURNED',
            // CANCELLED
            'CANCELLED' => 'CANCELLED',
            'CANCELED' => 'CANCELLED',
            'PUX43' => 'CANCELLED',
        ];

        return array_map(function ($key, $value) {
            return new MappedObject(['slug' => $key], ['slug' => $value]);
        }, array_keys($arr), $arr);
    }

    public function getIsDefault(): bool
    {
        return true;
    }

    public static function serviceConfig(): ?array
    {

        return [
            'base_url' => env('SMSA_EXPRESS_BASE_URL'),
            'create_awb_url' => '/api/shipment/b2c/new',
            'query_awb' => '/api/shipment/b2c/query/', // + tracking no
            'tracking_url' => '/api/track/single/{tracking_number}', // + tracking no
            'api_key_name' => 'apikey',
            'api_key_val' => env('SMSA_EXPRESS_API_KEY'),
            'WSDL_CREATE_ENABLED' => false,
            'WSDL_TRACK_ENABLED' => false,
            'WSDL_PASSKEY' => env('SMSA_EXPRESS_WSDL_PASSKEY'),
            'WSDL_CLIENT' => env('SMSA_EXPRESS_WSDL_CLIENT'),
        ];
    }

    public function getServiceConfig(): array
    {
        return self::serviceConfig();
    }

    public function getBranchesOpts(): ?ServiceBranchesOpts
    {
        return new ServiceBranchesOpts(
            load_for_shipper: true,
            load_for_consignee: false,
            required_for_shipper: false,
            required_for_consignee: false,
            format: 'relation_by_carrier',
            stored_in_drop_off_branches: false
        );
    }

    public function getAvDeliveryLocations(): array
    {
        // IN ShipServiceBuilder::AV_DELIVERY_LOC
        return ['home'];
    }
}
