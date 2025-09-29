<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Requests;

use App\Contracts\RequestInterface;
use Hypervel\Support\Facades\Log;

class ApiRequest extends RequestManager implements RequestInterface
{

    public function getRequestArray(): array
    {
        return $this->buildRequestData(false);
    }

    public function getReturnRequestArray(): array
    {
        return $this->buildRequestData(true);
    }

    protected function buildRequestData(bool $isReturn): array
    {

        foreach ($this->rawData as $k => $v) $$k = $v;
        $pickupAddressKey = $isReturn ? 'PickupAddress' : 'ShipperAddress';
        $deliverToAddress = $isReturn ? 'ReturnToAddress' : 'ConsigneeAddress';

        return [
            "{$pickupAddressKey}" => [
                "ContactName" => $shipper_name,
                "ContactPhoneNumber" => $shipper_phone,
                "Coordinates" => isset($shipper_coordinates) ? $shipper_coordinates : null,
                "Country" => strtoupper($shipper_country_code),
                "District" => isset($shipper_district) ? $shipper_district : ' ',
                "PostalCode" => isset($shipper_postal_code) ? $shipper_postal_code : ' ',
                "City" => $shipper_city,
                "AddressLine1" => $shipper_address_line_1,
                "AddressLine2" => isset($shipper_address_line_2) ? $shipper_address_line_2 : ' ',
            ],
            "{$deliverToAddress}" => [
                "ContactName" => $consignee_name,
                "ContactPhoneNumber" => "{$consignee_phone}",
                "ContactPhoneNumber2" => "{$consignee_phone}",
                "Coordinates" => isset($consignee_coordinates) ? $consignee_coordinates : null,
                "Country" => $consignee_country_code,
                "District" => isset($consignee_district) ? $consignee_district : ' ',
                "PostalCode" => isset($consignee_postal_code) ? $consignee_postal_code : ' ',
                "City" => $consignee_city,
                "AddressLine1" => $consignee_address_line_1,
                "AddressLine2" => isset($consignee_address_line_2) ? $consignee_address_line_2 : ' ',
                "ConsigneeID" => ""
            ],
            "OrderNumber" => "{$order_number}",
            "DeclaredValue" => 0.1,
            "CODAmount" => ($shipment_direction ?? 'shipment') == 'return' ? 0 : floatval($price),
            "Parcels" => (int)$number_of_pieces,
            "ShipDate" => now()->toDateTimeLocalString(),
            "ShipmentCurrency" => "SAR",
            "SMSARetailID" => $drop_off_branch_id ?? "0",
            "WaybillType" => "PDF",
            "Weight" => floatval($weight),
            "WeightUnit" => "KG",
            "ContentDescription" => $description
        ];
    }
}
