<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Requests;

use App\Contracts\RequestInterface;
use App\Integrations\Aramex\Traits\AramexClientTrait;
use App\Models\CarrierService;
use Hypervel\Support\Facades\Log;

class ApiRequest implements RequestInterface
{
    use AramexClientTrait;

    protected const DEFAULT_CURRENCY = 'SAR';
    protected const DEFAULT_COUNTRY = 'SA';
    protected const PICKUP_LOCATION = 'Shipper Location';
    protected const REPORT_ID = 9729;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null) {}


    public function getRequestArray(): array
    {
        return $this->buildRequestData(false);
    }

    public function getReturnRequestArray(): array
    {
        return $this->buildRequestData(true);
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }


    protected function buildRequestData(bool $isReturn): array
    {
        $clientInfo = $this->getClientInfo();
        $timesArrOpts = $this->getTimesArrOpts();
        $baseArr = [
            'ClientInfo' => $clientInfo,
            'Transaction' => !$isReturn ? $this->buildTransactionReferences() : null,
            'LabelInfo' => ['ReportID' => self::REPORT_ID, 'ReportType' => 'URL']
        ];
        $productConfig = $this->getProductConfig($isReturn);
        $shipmentParams = $this->buildShipmentParams($clientInfo, $productConfig, $timesArrOpts);

        $shipmentSingle = $baseArr + [
            'Shipments' => ['Shipment' => $shipmentParams[0]]
        ];

        $pickupParams = $baseArr + [
            'Pickup' => $this->buildPickupParams($shipmentParams, $productConfig, $timesArrOpts)
        ];

        Log::info('SHIPMENT ARR:', [
            'pickup' => $pickupParams,
            'shipment' => $shipmentSingle,
            'timesArr' => $timesArrOpts
        ]);

        return [
            'pickup' => $pickupParams,
            'shipment' => $shipmentSingle,
            'timesArr' => $timesArrOpts
        ];
    }
    protected function getProductConfig(bool $isReturn): array
    {
        $config = $this->carrier_service->service_config;

        return [
            'ProductType' => $isReturn ? $config['ProductTypeReturn'] : $config['ProductType'],
            'ProductGroup' => $config['ProductGroup']
        ];
    }
    protected function buildTransactionReferences(): array
    {
        $awbReference = data_get($this->rawData, 'awb_reference', '');
        $orderNmber = data_get($this->rawData, 'order_number', '');
        return [
            'Reference1' => "{$awbReference}-{$orderNmber}",
            'Reference2' => "{$orderNmber}",
            'Reference3' => '',
            'Reference4' => '',
            'Reference5' => '',
        ];
    }
    protected function buildShipmentParams(
        array $clientInfo,
        array $productConfig,
        array $timesArrOpts
    ): array {
        $awbReference = data_get($this->rawData, 'awb_reference', '');
        $orderNmber = data_get($this->rawData, 'order_number', '');
        return [
            [
                'Reference1' => "{$awbReference}-{$orderNmber}",
                'Reference2' => "{$orderNmber}",
                'Reference3' => '',
                'ForeignHAWB' => null,
                'TransportType' => 0,
                'Number' => null,
                'ShippingDateTime' => $timesArrOpts['st'],
                'DueDate' => $timesArrOpts['closing'],
                'PickupLocation' => self::PICKUP_LOCATION,
                'PickupGUID' => null,
                'Comments' => '',
                'AccountingInstrcutions' => '',
                'OperationsInstructions' => '',
                'Shipper' => $this->buildParty('shipper', false),
                'Consignee' => $this->buildParty('consignee', false),
                'ThirdParty' => $this->buildThirdParty($clientInfo),
                'Details' => $this->buildShipmentDetails($productConfig)
            ]
        ];
    }
    protected function buildParty(string $type, bool $isPickup): array
    {
        $prefix = $type === 'consignee' ? 'consignee_' : 'shipper_';
        $awbReference = data_get($this->rawData, 'awb_reference', '');
        $orderNmber = data_get($this->rawData, 'order_number', '');
        return [
            'Reference1' => "{$awbReference}-{$orderNmber}",
            'Reference2' => "{$orderNmber}",
            'AccountNumber' => $isPickup ? $this->getClientInfo()['AccountNumber'] : '',
            'PartyAddress' => $this->buildAddress($prefix),
            'Contact' => $this->buildContact($prefix, $isPickup)
        ];
    }
    protected function buildAddress(string $prefix): array
    {
        $data = $this->rawData;

        return [
            'Line1' => data_get($data, "{$prefix}address_line_1"),
            'Line2' => data_get($data, "{$prefix}line_2", ''),
            'Line3' => '',
            'City' => $data[$prefix . 'city'],
            'StateOrProvinceCode' => data_get($data, "{$prefix}district"),
            'PostCode' => data_get($data, "{$prefix}post_code", ''),
            'CountryCode' => data_get($data, "{$prefix}country_code", self::DEFAULT_COUNTRY)
        ];
    }
    protected function buildThirdParty(array $clientInfo): array
    {
        $party = $this->buildParty('shipper', true);
        $party['AccountNumber'] = $clientInfo['AccountNumber'];
        $party['Reference1'] = '';
        $party['Reference2'] = '';

        return $party;
    }
    protected function buildContact(string $prefix, bool $isPickup): array
    {
        $data = $this->rawData;
        $companyName = $isPickup
            ? ($data[$prefix . 'company_name'] ?? $data[$prefix . 'name'])
            : $data[$prefix . 'name'];

        return [
            'Department' => '',
            'PersonName' => $data[$prefix . 'name'],
            'Title' => '',
            'CompanyName' => $companyName,
            'PhoneNumber1' => $data[$prefix . 'phone'],
            'PhoneNumber1Ext' => '',
            'PhoneNumber2' => '',
            'PhoneNumber2Ext' => '',
            'FaxNumber' => '',
            'CellPhone' => $data[$prefix . 'phone'],
            'EmailAddress' => data_get($data, "{$prefix}email"),
            'Type' => ''
        ];
    }
    protected function buildShipmentDetails(array $productConfig): array
    {
        $data = $this->rawData;

        return [
            'Dimensions' => $this->getDimensionsData(),
            'ActualWeight' => ['Value' => (float)$data['weight'], 'Unit' => 'Kg'],
            'ProductGroup' => $productConfig['ProductGroup'],
            'ProductType' => $productConfig['ProductType'],
            'PaymentType' => '3',
            'PaymentOptions' => '',
            'Services' => '',
            'NumberOfPieces' => (int)($data['number_of_pieces'] ?? 1),
            'DescriptionOfGoods' => mb_substr($data['description'], 0, 49),
            'ChargeableWeight' => null,
            'GoodsOriginCountry' => $data['shipper_country_code'] ?? self::DEFAULT_COUNTRY,
            'CashOnDeliveryAmount' => ['Value' => (float)$data['price'], 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'InsuranceAmount' => ['Value' => 0, 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'CollectAmount' => ['Value' => 0, 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'CashAdditionalAmount' => ['Value' => 0, 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'CashAdditionalAmountDescription' => '',
            'CustomsValueAmount' => ['Value' => $this->getItemsTotalPrice(), 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'Items' => $this->formatShippedItems()
        ];
    }

    protected function buildPickupParams(
        array $shipmentParams,
        array $productConfig,
        array $timesArrOpts
    ): array {
        $awbReference = data_get($this->rawData, 'awb_reference', '');
        $orderNmber = data_get($this->rawData, 'order_number', '');
        return [
            'PickupAddress' => $this->buildPickupAddress(),
            'PickupContact' => $this->buildContact('shipper_', true),
            'PickupLocation' => self::PICKUP_LOCATION,
            'ReadyTime' => $timesArrOpts['st'],
            'PickupDate' => $timesArrOpts['st'],
            'LastPickupTime' => $timesArrOpts['closing'],
            'ClosingTime' => $timesArrOpts['closing'],
            'Comments' => '',
            'Reference1' => "{$awbReference}-{$orderNmber}",
            'Reference2' => "{$orderNmber}",
            'Vehicle' => '',
            'Shipments' => $shipmentParams,
            'PickupItems' => [$this->buildPickupItem($productConfig)],
            'Status' => 'Ready',
            'ExistingShipments' => null,
            'Branch' => null,
            'RouteCode' => null,
            'Dispatcher' => 0
        ];
    }

    protected function buildPickupAddress(): array
    {
        $data = $this->rawData;

        return [
            'Line1' => data_get($data, 'shipper_address_line_1'),
            'Line2' => data_get($data, 'shipper_line_2', ''),
            'Line3' => '',
            'City' => $data['shipper_city'],
            'StateOrProvinceCode' => data_get($data, 'shipper_district'),
            'PostCode' => $data['shipper_post_code'] ?? '',
            'CountryCode' => $data['shipper_country_code'] ?? self::DEFAULT_COUNTRY,
            'Longitude' => $data['shipper_longitude'] ?? 0,
            'Latitude' => $data['shipper_latitude'] ?? 0,
            'BuildingNumber' => null,
            'BuildingName' => null,
            'Floor' => null,
            'Apartment' => null,
            'POBox' => null,
            'Description' => null
        ];
    }

    protected function buildPickupItem(array $productConfig): array
    {
        $data = $this->rawData;

        return [
            'ProductGroup' => $productConfig['ProductGroup'],
            'ProductType' => $productConfig['ProductType'],
            'NumberOfShipments' => 1,
            'PackageType' => 'Box',
            'Payment' => '3',
            'Comments' => '',
            'NumberOfPieces' => $data['number_of_pieces'] ?? 1,
            'CashAmount' => ['Value' => (float)$data['price'], 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'ExtraCharges' => ['Value' => 0, 'CurrencyCode' => self::DEFAULT_CURRENCY],
            'ShipmentDimensions' => [
                'Length' => $data['length'] ?? 1,
                'Width' => $data['width'] ?? 1,
                'Height' => $data['height'] ?? 1,
                'Unit' => 'M'
            ],
            'ShipmentWeight' => ['Value' => (float)($data['weight'] ?? 1), 'Unit' => 'KG'],
            'ShipmentVolume' => ['Value' => 0.0, 'Unit' => 'Kg']
        ];
    }
    protected function getClientInfo(): array
    {
        $clientCredentials = data_get($this->rawData, 'contract_credentials', []);
        return $this->getAramexClientInfo($clientCredentials);
    }
}
