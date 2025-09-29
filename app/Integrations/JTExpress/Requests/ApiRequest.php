<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress\Requests;

use App\Contracts\RequestInterface;
use App\Integrations\JTExpress\Traits\JTExpressTrait;
use App\Models\CarrierService;
use App\Models\Country;
use Hypervel\Support\Arr;

class ApiRequest implements RequestInterface
{
    use JTExpressTrait;

    protected array $config;
    protected int $timeout = 900;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->config = $this->carrier_service?->service_config ?? [];
    }

    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        $items = isset($items) ? $items : [];

        return [
            "bizContent" => json_encode([
                "customerCode" => $this->getCustomerCode(),
                "digest" => $this->getContentDigestCode(),
                "serviceType" => "01",
                "orderType" => 2,
                "deliveryType" => "04",
                "countryCode" => "KSA",
                "receiver" => [
                    "address"           => $consignee_address_line_1,
                    "street"            => $consignee_street ?? $consignee_address_line_1,
                    "city"              => $consignee_city,
                    "mobile"            => $consignee_phone,
                    "mailBox"           => $consignee_email,
                    "phone"             => $consignee_phone,
                    "countryCode"       => Country::resolveInstance($consignee_country_code)->iso_3 ?? "KSA",
                    "name"              => $consignee_name,
                    "postCode"          => "",
                    "prov"              => $consignee_district ?? $consignee_city
                ],
                "expressType"   => "EZKSA",
                "weight"        => $weight,
                "remark"        => $store_name . ", " . $order_number,
                "txlogisticId"  => "$awb_reference",
                "goodsType"     =>  "ITN4",
                "priceCurrency" => "SAR",
                "totalQuantity" => strval(isset($number_of_pieces) ? $number_of_pieces : 1),
                "sender" => [
                    "address"           => $shipper_address_line_1,
                    "street"            => $shipper_street ?? $shipper_address_line_1,
                    "city"              => $shipper_city,
                    "mobile"            => $shipper_phone,
                    "mailBox"           => "info@storage-station.net",
                    "phone"             => $shipper_phone,
                    "countryCode"       => "KSA",
                    "name"              => $shipper_name,
                    "postCode"          =>  "",
                    "prov"              => $shipper_district ?? $shipper_city
                ],
                "itemsValue"        => (int)$price,
                "operateType"       => 1,
                "payType"           => "PP_PM",
                "isUnpackEnabled"   => 0,
                'items' => $this->getItems($items),

            ])
        ];
    }

    public function getReturnRequestArray(): array
    {
        return $this->getRequestArray();
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }


    protected function getItems(array $items): array
    {
        return collect($items)->map(function ($item) {
            return [
                'itemName' =>  Arr::get($item, 'name'),
                'priceCurrency' => Arr::get($item, 'amounts.total.currency'),
                'itemValue' => Arr::get($item, 'amounts.total.amount'),
            ];
        })->toArray();
    }
}
