<?php

declare(strict_types=1);

namespace App\Initiators\SPL;

use App\Integrations\SPL\SPLServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Enums\OptionalRequiredPreventedEnum;
use App\ShipmentServicesHandlers\Objects\AvailabilityOptions;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\Objects\ServiceWeightSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class SPLServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = false;
    public const CARRIER_NAME = 'spl';
    public const SERVICE_SLUG = 'spl_dom_dry_stddlv_stdwt_retail_to_door';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = Carrier::updateOrCreate(['carrier' => 'spl'], [
            'carrier' => 'spl',
            'logo' => 'spl.png',
            'user_label_en' => 'SPL',
            'user_label_ar' => 'سبل',
        ]);

        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'SPL Std Retail To Door';
    }

    public function getLabelAr(): string
    {
        return 'سبل شحن عادي - من الفرع للعميل';
    }

    public function getLabelEn(): string
    {
        return 'SPL Standard - Retail To Door';
    }

    public function getIsActive(): bool
    {
        return true;
    }

    public function getAvailablityOptions(): AvailabilityOptions
    {
        return new AvailabilityOptions(true, false);
    }



    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('spl/SPLCitiesSeeder.php'), 'queue' => true],
        ];
    }

    public function getReturnServiceId(): int|null
    {
        return null;
    }

    public function getIsReturnService(): bool
    {
        return true;
    }


    public function getHandlerClass(): string
    {
        return SPLServiceClient::class;
    }

    public function getCodAvailable(): bool
    {
        return false;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        $service_notes = [
            'يتم تصفية الفروع بحسب المدينة التي تم تحديدها للمرسل',
            'إذا لم تتوفر فروع في المدينة المحددة مباشرة يتم تثفية الفروع بحسب المحافظة أو المدينة الرئيسية إذا أمكن'
        ];

        return new ServiceNotes(
            pickup_notes: $this->getPickupNotes(),
            service_notes: $service_notes,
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


    /**
     * @throws \Exception
     */
    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(false, 0, 1, false);
    }

    /**
     * @return ServiceODAOpts
     */
    public function getODAConfig(): ServiceODAOpts
    {
        return new ServiceODAOpts();
    }


    public function getPickupNotes(): array
    {
        return [
            'تسليم الشحنات في الفروع من الساعة التاسعة صباحاً وحتى الخامسة مساءً',
        ];
    }

    public function getWeight(): ServiceWeightSpecs
    {
        return new ServiceWeightSpecs(15, max_permitted_weight: 90, max_parcels_count: 3, max_parcel_weight: 30);
    }


    public function getStatusMappingObject(): array|null
    {
        $dest_arr = [
            trim('251') => 'CUSTOMS CLEARANCE',
            trim('292') => 'PROCESSING',
            trim('305') => 'PROCESSING',
            trim('316') => 'RETURN PROCESS STARTED',
            trim('45') => 'PROCESSING',
            trim('47') => 'PICKED UP',
            trim('68') => 'PROCESSING',
            trim('EDG   ') => 'OUT FOR DELIVERY',
            trim('221') => 'LOST OR DAMAGED',
            trim('229') => 'PROCESSING',
            trim('248') => 'PROCESSING',
            trim('259') => 'PROCESSING',
            trim('263') => 'PROCESSING',
            trim('269') => 'OUT FOR DELIVERY',
            trim('272') => 'PROCESSING',
            trim('296') => 'OUT FOR DELIVERY',
            trim('318') => 'PROCESSING',
            trim('34') => 'PROCESSING',
            trim('380') => 'PICKED UP',
            trim('88') => 'PROCESSING',
            trim('127') => 'PROCESSING',
            trim('2') => 'OUT FOR DELIVERY',
            trim('217') => 'PROCESSING',
            trim('379') => 'ACTION NEEDED',
            trim('52') => 'OUT FOR DELIVERY',
            trim('53') => 'OUT FOR DELIVERY',
            trim('128') => 'OUT FOR DELIVERY',
            trim('18') => 'DELIVERED',
            trim('191') => 'TRIAL FAILURE',
            trim('246') => 'RETURNED',
            trim('319') => 'ACTION NEEDED',
            trim('32') => 'TRIAL FAILURE',
            trim('66') => 'OUT FOR DELIVERY',
            trim('1') => 'ARRIVED TO DELIVERY OFFICE',
            trim('223') => 'CUSTOMS CLEARANCE',
            trim('262') => 'CUSTOMS CLEARANCE',
            trim('295') => 'ON AIR TRANSPORTAION',
            trim('33') => 'OUT FOR DELIVERY',
            trim('389') => 'ARRIVED TO DELIVERY OFFICE',
            trim('6') => 'ARRIVED TO DELIVERY OFFICE',
            trim('RET   ') => 'RETURNED',
            trim('208') => 'PROCESSING',
            trim('222') => 'PROCESSING',
            trim('294') => 'PROCESSING',
            trim('298') => 'ON AIR TRANSPORTAION',
            trim('300') => 'OUT FOR DELIVERY',
            trim('323') => 'PROCESSING',
            trim('328') => 'CUSTOMS CLEARANCE',
            trim('333') => 'ARRIVED TO DELIVERY OFFICE',
            trim('336') => 'ACTION NEEDED',
            trim('388') => 'OUT FOR DELIVERY',
            trim('7') => 'ARRIVED TO DELIVERY OFFICE',
            trim('92') => 'OUT FOR DELIVERY',
            trim('EDE   ') => 'PROCESSING',
            trim('20') => 'TRIAL FAILURE',
            trim('202') => 'ARRIVED TO DELIVERY OFFICE',
            trim('297') => 'ON AIR TRANSPORTAION',
            trim('299') => 'ON AIR TRANSPORTAION',
            trim('317') => 'RETURNED',
            trim('320') => 'CUSTOMS CLEARANCE',
            trim('48') => 'CANCELED',
            trim('I     ') => 'DELIVERED',
            trim('121') => 'ARRIVED TO DELIVERY OFFICE',
            trim('129') => 'OUT FOR DELIVERY',
            trim('130') => 'OUT FOR DELIVERY',
            trim('142') => 'OUT FOR DELIVERY',
            trim('154') => 'CANCELED',
            trim('288') => 'OUT FOR DELIVERY',
            trim('335') => 'OUT FOR DELIVERY',
            trim('378') => 'ACTION NEEDED',
            trim('77') => 'CUSTOMS CLEARANCE',
            trim('9') => 'PROCESSING',
            trim('H     ') => 'TRIAL FAILURE',
            trim('329') => 'PROCESSING',
        ];
        return array_map(
            fn($key, $value) => new MappedObject(['slug' => $key], ['slug' => $value]),
            array_keys($dest_arr),
            $dest_arr
        );
    }

    public function getRequirements(): ServiceRequirementsSpecs
    {
        return new ServiceRequirementsSpecs(OptionalRequiredPreventedEnum::OPTIONAL, multi_consignees_supported: true);
    }


    public function getIsDefault(): bool
    {
        return false;
    }

    public function getServiceConfig(): ?array
    {
        return self::serviceConfig();
    }

    public static function serviceConfig(): ?array
    {
        return [
            'credentials' => [
                'userName' => env('SPL_USERNAME'),
                'password' => env('SPL_PASSWORD'),
                'grant_type' => 'password'
            ],
            'CRMAccountId' => env('SPL_CRMACCOUNT_ID'),
            'ContractId' =>  env('SPL_CONTRACT_ID'),
            'base_url' => env('SPL_BASE_URL'),
            'v' => '',
            'login_url' => 'Token',
            'create_awb_url' => 'api/CreditSale/AddUPDSPickupDelivery',
            'tracking_url' => 'api/Tracking/GetItemEvents',
            'all_regions' => 'api/GIS/GetAllRegions',
            'cities_by_region' => 'api/GIS/GetCitiesByRegion',
            'token_cache_key' => env('SPL_TOKEN_CACHE_KEY'),
            'sender_address_type_id' => ['3', '4'],
            'receiver_address_type_id' => ['6', '10'],
            'PickupType' => 0
        ];
    }

    public function getBranchesOpts(): ?ServiceBranchesOpts
    {
        return new ServiceBranchesOpts(
            true,
            false,
            true,
            required_for_consignee: false,
            format: 'relation_by_carrier',
            stored_in_drop_off_branches: false,
            branches_values_callback: null
        );
    }



    public function getAvDeliveryLocations(): array
    {
        return ['home'];
    }
}
