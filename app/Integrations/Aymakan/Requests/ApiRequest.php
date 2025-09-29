<?php

declare(strict_types=1);

namespace App\Integrations\Aymakan\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;

class ApiRequest implements RequestInterface
{

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null) {}

    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        $payment_type = $payment_type == 'cc' ? 0 : 1;
        return [

            "requested_by" => $shipper_name,
            "declared_value" => $price,
            "declared_value_currency" => "SAR",
            "reference" => $order_number . "-" . time(),
            "is_cod" => $payment_type,
            "cod_amount" => $price,
            "currency" => "SAR",
            "fulfilment_customer_name" => $shipper_name,
            "delivery_name" => $consignee_name,
            "delivery_email" => $consignee_email ?? null,
            "delivery_city" => $consignee_city,
            "delivery_address" => $consignee_address_line_1,
            // "delivery_neighbourhood" => "Al Sahafa",
            // "delivery_postcode" => "",
            "delivery_country" => $consignee_country_code,
            "delivery_phone" => PhoneNumberService::get($consignee_phone),
            "delivery_description" => $description,
            "collection_name" => $shipper_name,
            "collection_email" => $shipper_email,
            "collection_city" => $shipper_city,
            "collection_address" => $shipper_address_line_1,
            // "collection_neighbourhood" => "Buraidah",
            // "collection_postcode" => "",
            "collection_country" => $shipper_country_code,
            "collection_phone" => PhoneNumberService::get($shipper_phone),
            "collection_description" => "",
            "weight" => $weight,
            "pieces" => $number_of_pieces,
            "items_count" => 1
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
}
