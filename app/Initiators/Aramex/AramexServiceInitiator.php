<?php

declare(strict_types=1);

namespace App\Initiators\Aramex;

use App\Initiators\Aramex\Seeders\AramexSeeder;
use App\Integrations\Aramex\AramexServiceClient;
use App\Models\Carrier;
use App\Models\ServiceCategory;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesData;
use App\ShipmentServicesHandlers\Objects\ServiceBranchesOpts;
use App\ShipmentServicesHandlers\Objects\ServiceNotes;
use App\ShipmentServicesHandlers\Objects\ServiceODAOpts;
use App\ShipmentServicesHandlers\Objects\ServicePickupOpts;
use App\ShipmentServicesHandlers\Objects\ServiceRequirementsSpecs;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappedObject;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorAbstract;
use App\ShipmentServicesHandlers\ShipmentServiceBuilder\InitiatorInterface;

class AramexServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    public const RUN_ON_COUNTRY = 'SA';
    public const INIT = true;
    public const CARRIER_NAME = 'aramex';
    public const SERVICE_SLUG = 'aramex_dom_dry_stddlv_stdwt';

    public function __construct(?Carrier $carrier = null, $attributes = [])
    {
        $carrierObj = $carrier ?? Carrier::where('carrier', self::CARRIER_NAME)->first();
        parent::__construct($carrierObj, $attributes);
    }

    public function seedServiceDependencies(): array
    {
        return [
            ['seeder_path' => self::getSeederPath('aramex/AramexSeeder.php'), 'queue' => true],
        ];
    }

    public function getSlug(): string
    {
        return self::SERVICE_SLUG;
    }

    public function getName(): string
    {
        return 'Aramex Standard';
    }

    public function getLabelAr(): string
    {
        return 'أرامكس شحن عادي';
    }

    public function getLabelEn(): string
    {
        return 'Aramex Standard';
    }

    public function getServiceCategories(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 1)->first()->id;
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->first()->id;
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->first()->id;
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;
        return ['time' => $stdTimeId, 'weight' => $stdWeightId, 'temp' => $stdTempId, 'in_out' => $inOutId];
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
        return AramexServiceClient::class;
    }


    public function getServiceNotes(): ?ServiceNotes
    {
        return new ServiceNotes(
            pickup_notes: $this->getPickupNotes(),
            features_notes: $this->getFeaturesNotes()
        );
    }

    private function getPickupNotes(): array
    {
        return [
            'التقاط الشحنات من الساعة التاسعة صباحاً وحتى الخامسة مساءً',
            'ليست كل المدن مدعومة بخدمة التقاط الشحنات',
            'اذا لم يظهر رقم معرف الالتقاط في جدول الشحنات ، برجاء تسليم شحناتك لأقرب فرع',
        ];
    }

    public function getFeaturesNotes(): array
    {
        $inOutId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 2)->value('id');
        $stdTimeId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 3)->value('id');
        $stdTempId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 6)->value('id');
        $stdWeightId = ServiceCategory::query()->withoutGlobalScopes()->where('id', 8)->first()->id;

        return $this->getFeaturesNotess($inOutId, $stdTimeId, $stdTempId, $stdWeightId);
    }

    /**
     * @throws \Exception
     */
    public function getPickupFromCustomers(): ServicePickupOpts
    {
        return new ServicePickupOpts(true, 0, 1, true, branch_dropoff_available: true);
    }

    /**
     * @return ServiceODAOpts
     */
    public function getODAConfig(): ServiceODAOpts
    {
        return new ServiceODAOpts();
    }

    public function getRequirements(): ServiceRequirementsSpecs
    {
        return new ServiceRequirementsSpecs(max_allowed_cod_amount: 7500);
    }


    public function getStatusMappingObject(): array|null
    {
        $arr = [
            // READY FOR SHIPMENT
            'SH014' => 'READY FOR SHIPMENT',
            'SH008' => 'READY FOR SHIPMENT',
            'SH448' => 'READY FOR SHIPMENT',
            'SH203' => 'READY FOR SHIPMENT',
            'SH278' => 'READY FOR SHIPMENT',
            'SH299' => 'READY FOR SHIPMENT',
            'SH308' => 'READY FOR SHIPMENT',
            'SH312' => 'READY FOR SHIPMENT',
            // OUT FOR DELIVERY
            'SH001' => 'OUT FOR DELIVERY',
            'SH003' => 'OUT FOR DELIVERY',
            'SH004' => 'OUT FOR DELIVERY',
            'SH012' => 'OUT FOR DELIVERY',
            'SH022' => 'OUT FOR DELIVERY',
            'SH034' => 'OUT FOR DELIVERY',
            'SH035' => 'OUT FOR DELIVERY',
            'SH382' => 'OUT FOR DELIVERY',
            'SH521' => 'OUT FOR DELIVERY',
            'SH577' => 'OUT FOR DELIVERY',
            'SH041' => 'OUT FOR DELIVERY',
            'SH043' => 'OUT FOR DELIVERY',
            'SH044' => 'OUT FOR DELIVERY',
            'SH047' => 'OUT FOR DELIVERY',
            'SH158' => 'OUT FOR DELIVERY',
            'SH160' => 'OUT FOR DELIVERY',
            'SH162' => 'OUT FOR DELIVERY',
            'SH163' => 'OUT FOR DELIVERY',
            'SH164' => 'OUT FOR DELIVERY',
            'SH222' => 'OUT FOR DELIVERY',
            'SH228' => 'OUT FOR DELIVERY',
            'SH230' => 'OUT FOR DELIVERY',
            'SH237' => 'OUT FOR DELIVERY',
            'SH249' => 'OUT FOR DELIVERY',
            'SH251' => 'OUT FOR DELIVERY',
            'SH252' => 'OUT FOR DELIVERY',
            'SH261' => 'OUT FOR DELIVERY',
            'SH270' => 'OUT FOR DELIVERY',
            'SH271' => 'OUT FOR DELIVERY',
            'SH272' => 'OUT FOR DELIVERY',
            'SH273' => 'OUT FOR DELIVERY',
            'SH275' => 'OUT FOR DELIVERY',
            'SH279' => 'OUT FOR DELIVERY',
            'SH295' => 'OUT FOR DELIVERY',
            'SH296' => 'OUT FOR DELIVERY',
            'SH314' => 'OUT FOR DELIVERY',
            'SH369' => 'OUT FOR DELIVERY',
            'SH375' => 'OUT FOR DELIVERY',
            'SH376' => 'OUT FOR DELIVERY',
            'SH406' => 'OUT FOR DELIVERY',
            'SH449' => 'OUT FOR DELIVERY',
            'SH450' => 'OUT FOR DELIVERY',
            'SH451' => 'OUT FOR DELIVERY',
            'SH452' => 'OUT FOR DELIVERY',
            'SH453' => 'OUT FOR DELIVERY',
            'SH454' => 'OUT FOR DELIVERY',
            'SH455' => 'OUT FOR DELIVERY',
            'SH456' => 'OUT FOR DELIVERY',
            'SH457' => 'OUT FOR DELIVERY',
            'SH458' => 'OUT FOR DELIVERY',
            'SH459' => 'OUT FOR DELIVERY',
            'SH460' => 'OUT FOR DELIVERY',
            'SH461' => 'OUT FOR DELIVERY',
            'SH462' => 'OUT FOR DELIVERY',
            'SH463' => 'OUT FOR DELIVERY',
            'SH464' => 'OUT FOR DELIVERY',
            'SH465' => 'OUT FOR DELIVERY',
            'SH466' => 'OUT FOR DELIVERY',
            'SH467' => 'OUT FOR DELIVERY',
            'SH468' => 'OUT FOR DELIVERY',
            'SH469' => 'OUT FOR DELIVERY',
            'SH470' => 'OUT FOR DELIVERY',
            'SH471' => 'OUT FOR DELIVERY',
            'SH472' => 'OUT FOR DELIVERY',
            'SH473' => 'OUT FOR DELIVERY',
            'SH504' => 'OUT FOR DELIVERY',
            'SH505' => 'OUT FOR DELIVERY',
            'SH513' => 'OUT FOR DELIVERY',
            'SH515' => 'OUT FOR DELIVERY',
            'SH519' => 'OUT FOR DELIVERY',
            'SH517' => 'OUT FOR DELIVERY',
            'SH518' => 'OUT FOR DELIVERY',
            'SH533' => 'OUT FOR DELIVERY',
            'SH077' => 'OUT FOR DELIVERY',
            'SH578' => 'OUT FOR DELIVERY',
            'SH537' => 'OUT FOR DELIVERY',
            'SH073' => 'OUT FOR DELIVERY',
            // TRIAL FAILURE
            'SH033' => 'TRIAL FAILURE',
            'SH074' => 'TRIAL FAILURE',
            'SH076' => 'TRIAL FAILURE',
            'SH157' => 'TRIAL FAILURE',
            'SH247' => 'TRIAL FAILURE',
            'SH257' => 'TRIAL FAILURE',
            'SH294' => 'TRIAL FAILURE',
            'SH479' => 'TRIAL FAILURE',
            'SH480' => 'TRIAL FAILURE',
            'SH484' => 'TRIAL FAILURE',
            'SH491' => 'TRIAL FAILURE',
            'SH625' => 'TRIAL FAILURE',
            'SH531' => 'TRIAL FAILURE',
            'SH516' => 'TRIAL FAILURE',
            'SH313' => 'TRIAL FAILURE',
            // DELIVERY FAILURE
            'SH071' => 'DELIVERY FAILURE',
            // RETURNED
            'SH069' => 'RETURNED',
            'SH407' => 'RETURNED',
            'SH559' => 'RETURNED',
            // DELIVERED
            'SH005' => 'DELIVERED',
            'SH006' => 'DELIVERED',
            'SH007' => 'DELIVERED',
            'SH154' => 'DELIVERED',
            'SH234' => 'DELIVERED',
            'SH496' => 'DELIVERED',
            'SH534' => 'DELIVERED',
            'SH597' => 'DELIVERED',
            'SH239' => 'DELIVERED',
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
            'USERNAME' => env('ARAMEX_WSDL_USERNAME'),
            'PASSWORD' => env('ARAMEX_WSDL_PASSWORD'),
            'ACCOUNT_COUNTRY_CODE' => env('ARAMEX_ACCOUNT_COUNTRY_CODE', 'SA'),
            'ACCOUNT_NUMBER' => env('ARAMEX_WSDL_ACCOUNT_NUMBER'),
            'ACCOUNT_ENTITY' => env('ARAMEX_WSDL_ACCOUNT_ENTITY'),
            'ACCOUNT_PIN' => env('ARAMEX_WSDL_ACCOUNT_PIN'),
            'ACCOUNT_SOURCE' => env('ARAMEX_ACCOUNT_SOURCE', 24),
            'TRACK_WSDL_CLIENT' => 'https://app.bolesa.net/storage/aramex-tracking.wsdl',
            'CREATE_WSDL_CLIENT' => /*initSoapClient*/ ('https://ws.aramex.net/ShippingAPI.V2/Shipping/Service_1_0.svc?wsdl'),
            'JSON_CREATE_SHIPMENT' => 'https://ws.aramex.net/ShippingAPI.V2/Shipping/Service_1_0.svc/json/CreateShipments',
            'JSON_CREATE_PICKUP' => 'https://ws.aramex.net/ShippingAPI.V2/Shipping/Service_1_0.svc/json/CreatePickup',
            'JSON_TRACK' => 'https://ws.aramex.net/ShippingAPI.V2/Tracking/Service_1_0.svc/json/TrackShipments',
            'JSON_GET_RATE' => 'https://ws.aramex.net/ShippingAPI.V2/RateCalculator/Service_1_0.svc/json/CalculateRate',
            'DRIVER' => 'API',
            'ProductGroup' => 'DOM',
            'ProductType' => 'CDS',
            'ProductTypeReturn' => 'RTC',
            'PaymentType' => '3',
        ];
    }

    public function getDropOffBranches(): ?ServiceBranchesData
    {
        return new ServiceBranchesData('url', 'https://www.aramex.com/sa/en/find-aramex-office');
    }

    public function getAvDeliveryLocations(): array
    {
        // IN ShipServiceBuilder::AV_DELIVERY_LOC
        return ['home'];
    }
}
