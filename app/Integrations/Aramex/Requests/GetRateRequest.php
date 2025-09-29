<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Requests;

use App\Contracts\RequestInterface;
use App\Integrations\Aramex\Traits\AramexClientTrait;
use App\Models\CarrierService;

class GetRateRequest implements RequestInterface
{
    use AramexClientTrait;


    public function __construct(protected array $data,  protected ?CarrierService $carrier_service = null) {}


    public function getRequestArray(): array
    {
        $clientCredentials = data_get($this->data, 'clientCredentials', []);
        $clientInfo = $this->getAramexClientInfo($clientCredentials);
        $app_name = data_get($this->data, 'app_name');
        $defaultCurrencyCode = localCountry($app_name)->currency_code ?? 'SAR';
        $defaultCountryCode = localCountry($app_name)->iso_2;
        foreach ($this->data as $k => $v) $$k = $v;

        $service_config = $this->carrier_service->service_config;
        $productType = $service_config['ProductType'];
        $productGroup = $service_config['ProductGroup'];

        $baseArr = [
            'ClientInfo'     => $clientInfo,
            'Transaction'    => [
                'Reference1'            => "",
                'Reference2'            => "",
                'Reference3'            => '',
                'Reference4'            => '',
                'Reference5'            => '',
            ],
            "PreferredCurrencyCode" => $defaultCurrencyCode,
        ];
        $destination = [
            "DestinationAddress" => [
                "Line1" => $consignee_address_line_1,
                "Line2" => $consignee_line_2 ?? "",
                "Line3" => "",
                "City" => $consignee_city,
                "StateOrProvinceCode" => "",
                "PostCode" => "",
                "CountryCode" => $consignee_country_code,
                "Longitude" => $consignee_latitude ?? 0,
                "Latitude" => $consignee_longitude ?? 0,
                "BuildingNumber" => null,
                "BuildingName" => null,
                "Floor" => null,
                "Apartment" => null,
                "POBox" => null,
                "Description" => null
            ]
        ];
        $origin =  [
            "OriginAddress" => [
                "Line1" => $shipper_address_line_1,
                "Line2" => $shipper_line_2 ?? "",
                "Line3" => "",
                "City" => $shipper_city,
                "StateOrProvinceCode" => "",
                "PostCode" => "",
                "CountryCode" => $shipper_country_code,
                "Longitude" => $shipper_latitude ?? 0,
                "Latitude" => $shipper_longitude ?? 0,
                "BuildingNumber" => null,
                "BuildingName" => null,
                "Floor" => null,
                "Apartment" => null,
                "POBox" => null,
                "Description" => null
            ]
        ];
        /*Shipment Array*/
        $shipmentParams = [
            "ShipmentDetails" => [
                'Dimensions' => $this->getDimensionsData(),
                'ActualWeight' => ['Value' => floatval($weight), 'Unit' => 'KG'],
                'ProductGroup'           => $productGroup,
                'ProductType'            => $productType,
                'PaymentType'            => '3',
                'PaymentOptions'         => '',
                'NumberOfPieces'         => isset($number_of_pieces) ? (int)$number_of_pieces : 1,
                'DescriptionOfGoods'     => mb_substr($description, 0, 49),
                "ChargeableWeight"       => null,
                'GoodsOriginCountry'     =>  $shipper_country_code ?? $defaultCountryCode,
                'CustomsValueAmount' =>  ['Value' => $this->getItemsTotalPrice(), 'CurrencyCode' => $defaultCurrencyCode],
                "CashOnDeliveryAmount" => null,
                "InsuranceAmount" => null,
                "CashAdditionalAmount" => null,
                "CashAdditionalAmountDescription" => null,
                "CollectAmount" => null,
                "Services" => "",
                "Items" => null, //$shipped_items,
                "DeliveryInstructions" => null
            ]
        ];

        return array_merge($baseArr, $destination, $origin, $shipmentParams);
    }

    public function getRawData(): array
    {
        return $this->data;
    }

    public function getReturnRequestArray(): array
    {
        return [];
    }
}
