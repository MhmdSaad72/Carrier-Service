<?php

declare(strict_types=1);

namespace App\Integrations\IMile\Requests;

use App\Contracts\RequestInterface;
use App\Integrations\IMile\Traits\AuthenticatesWithImile;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;
use Carbon\Carbon;
use Hypervel\Support\Arr;

class ApiRequest implements RequestInterface
{
    use AuthenticatesWithImile;

    protected array $config;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->config = $this->carrier_service?->service_config;
    }

    public function getRequestArray(): array
    {
        return $this->buildRequestData(false);
    }

    public function getReturnRequestArray(): array
    {
        $payload = $this->buildRequestData(true);
        $payload['param']['originalWaybillNo'] = data_get($this->rawData, 'tracking_number');
        return $payload;
    }


    public function getRawData(): array
    {
        return $this->rawData;
    }

    protected function buildRequestData(bool $isReturn): array
    {
        $config = $this->carrier_service->service_config;
        $orderType = $isReturn ? '200' : '100';
        $deliveryService = $isReturn ? 'Self-dropoff:' : 'Delivery';
        $shipped_items = data_get($this->rawData, 'shipped_items', []);
        return [
            'customerId' => data_get($config, 'credentials.customerId'),
            'sign' => data_get($config, 'credentials.sign'),
            'accessToken' => $this->fetchAccessToken(),
            'signMethod' => data_get($config, 'credentials.signMethod'),
            'format' => data_get($config, 'credentials.format'),
            'version' => data_get($config, 'credentials.version'),
            'timestamp' => now()->timestamp,
            'timeZone' => data_get($config, 'credentials.timeZone'),
            'param' => [
                "orderNo" => data_get($this->rawData, 'order_number'),
                "orderType" => $orderType,
                'senderInfo' => $this->getSenderInfo($this->rawData),
                'consigneeInfo' => $this->getConsigneeInfo($this->rawData),
                'packageInfo' => $this->getPackageInfo($this->rawData),
                'serviceInfo' => $this->getServiceInfo($deliveryService),
                'skuInfos' => $this->getSkuInfos($shipped_items)
            ]
        ];
    }

    /**
     * Get sender address details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getSenderInfo(array $rawData): array
    {
        return [
            "addressType" => "warehouse",
            "contactCompany" => data_get($rawData, 'shipper_company_name', ''),
            "contacts" => $rawData['shipper_name'],
            "phone" => PhoneNumberService::get($rawData['shipper_phone'], $rawData['shipper_country_code']),
            "backupPhone" => "",
            "country" => strtoupper($rawData['shipper_country_code']),
            "province" => "",
            "city" => data_get($rawData, 'shipper_city'),
            "area" => data_get($rawData, 'shipper_city'),
            "address" => $rawData['shipper_address_line_1'],
            "longitude" => data_get($rawData, 'shipper_longitude', 0),
            "latitude" => data_get($rawData, 'shipper_latitude', 0),
            "email" => "",
            "suburb" => "",
            "zipCode" => "",
            "street" => "",
            "externalNo" => "",
            "internalNo" => "",
        ];
    }

    /**
     * Get receiver address details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getConsigneeInfo(array $rawData): array
    {
        return [
            "addressType" => "customer",
            "contactCompany" => "",
            "contacts" => $rawData['consignee_name'],
            "phone" => PhoneNumberService::get($rawData['consignee_phone'], $rawData['consignee_country_code']),
            "backupPhone" => "",
            "email" => "",
            "country" => strtoupper($rawData['consignee_country_code']),
            "province" => "",
            "city" => data_get($rawData, 'consignee_city'),
            "area" => data_get($rawData, 'consignee_city'),
            "address" => $rawData['consignee_address_line_1'],
            "longitude" => data_get($rawData, 'consignee_longitude', 0),
            "latitude" => data_get($rawData, 'consignee_latitude', 0),
            "suburb" => "",
            "zipCode" => "",
            "street" => "",
            "externalNo" => "",
            "internalNo" => "",
            "idNo" => "",
            "idCardFrontImg" => "",
            "idCardBackImg" => "",
        ];
    }

    /**
     * Get shipment data details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getPackageInfo(array $rawData): array
    {
        $payment_method = $rawData['payment_type'] === "cod" ? "Cash" : "POS";
        $collectingMoney = $rawData['payment_type'] === "cod" ? $rawData['price'] : 0;
        $number_of_pieces = firstKeyValue($rawData, ['pieces', 'number_of_pieces'], 1);
        $parcels = Arr::get($rawData, 'parcels', []) ?? [];
        return [
            "goodsType" => "Parcel",
            "paymentMethod" => $payment_method,
            "collectingMoney" => $collectingMoney,
            "totalCount" => $number_of_pieces,
            "grossWeight" => floatval($rawData['weight']),
            "clientDeclaredCurrency" => "Local",
            "totalVolume" => $this->getTotalVolume($parcels),
            // "clientDeclaredValue" => "15",
            // "productValue" => "",
            // "productValueCurrency" => "",
            // "length" => "",
            // "width" => "",
            // "high" => "",
        ];
    }

    protected function getServiceInfo(string $deliveryService): array
    {
        // $deliveryService = $shipment_direction == 'return' ? 'Self-dropoff:' : 'Delivery';
        $currentTime = Carbon::now();
        $expectedPickupDate = $currentTime->between(Carbon::createFromTime(8, 0), Carbon::createFromTime(13, 59))
            ? $currentTime->format('Y-m-d')
            : $currentTime->addDay()->format('Y-m-d');

        return [
            "logisticsProductCode" => "",
            "pickupService" => "1",
            "expectedPickupDate" => $expectedPickupDate,
            "deliveryService" => $deliveryService,
            "deliveryRequirements" => ""
        ];
    }

    protected function getSkuInfos($shipped_items): array
    {
        $shipped_items = !empty($shipped_items) ? $shipped_items : [
            [
                'sku' => 'SKU' . rand(10000, 99999),
                'name' => 'Product ' . rand(1, 100),
                'qty' => rand(1, 10),
                'price' => rand(1, 100) + rand(0, 99) / 100,
            ]
        ];
        return collect($shipped_items)->map(function ($item) {
            return [
                "skuNo" => data_get($item, 'sku'),
                "skuName" => data_get($item, 'name'),
                "skuDesc" => data_get($item, 'name'),
                "skuQty" => data_get($item, 'qty'),
                "skuDeclaredValue" => data_get($item, 'price'),
                "skuWeight" => 1,
                "skuVolume" => 1,
                "skuHsCode" => "",
                "skuUrl" => ""
            ];
        })->toArray();
    }

    protected function getTotalVolume(?array $parcels = []): int
    {
        return collect($parcels)->sum(function ($parcel) {
            return $parcel['height'] * $parcel['width'] * $parcel['length'];
        }) ?: 1;
    }
}
