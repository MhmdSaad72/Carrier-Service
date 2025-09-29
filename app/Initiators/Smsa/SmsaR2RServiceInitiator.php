<?php

declare(strict_types=1);

namespace App\Initiators\Smsa;

use App\Initiators\Smsa\Seeders\SMSABranchesSeeder;
use App\Integrations\Smsa\SmsaServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class SmsaR2RServiceInitiator extends SmsaServiceInitiator implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'smsa';
    public const SERVICE_SLUG = 'smsa_dom_dry_r2r';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }


    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('smsa/SMSABranchesSeeder.php'), 'queue' => true],
        ];
    }

    public function getIsActive(): bool
    {
        return true;
    }


    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }


    public function getName(): string
    {
        return 'SMSA R2R';
    }

    public function getLabelAr(): string
    {
        return 'سمسا من تاجر إلى تاجر';
    }

    public function getLabelEn(): string
    {
        return 'SMSA Retail To Retail';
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

    public function getIsDefault(): bool
    {
        return false;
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


    public function getServiceConfig(): array
    {
        return [
            'base_url' => env('SMSA_EXPRESS_BASE_URL'),
            'create_awb_url' => '/api/shipment/b2c/new',
            'query_awb' => '/api/shipment/b2c/query/', // + tracking no
            'tracking_url' => '/api/track/single/{tracking_number}', // + tracking no
            'api_key_name' => 'apikey',
            'api_key_val' => env('SMSA_R2R_API_KEY'),
            'WSDL_CREATE_ENABLED' => false,
            'WSDL_TRACK_ENABLED' => false,
            'WSDL_PASSKEY' => env('SMSA_EXPRESS_WSDL_PASSKEY'),
            'WSDL_CLIENT' => env('SMSA_EXPRESS_WSDL_CLIENT'),
        ];
    }

    public function getBranchesOpts(): ?ServiceBranchesOpts
    {

        return new ServiceBranchesOpts(
            load_for_shipper: true,
            load_for_consignee: true,
            required_for_shipper: false,
            required_for_consignee: true,
            format: 'relation_by_carrier',
            stored_in_drop_off_branches: false
        );
    }

    public function getAvDeliveryLocations(): array
    {
        return ['branch'];
    }
}
