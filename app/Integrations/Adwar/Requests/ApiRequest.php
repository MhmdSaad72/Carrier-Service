<?php

declare(strict_types=1);

namespace App\Integrations\Adwar\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;

class ApiRequest implements RequestInterface
{
    // protected ?User $user = null;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null) {}

    /**
     * @return array
     */
    /**
     * @param array $rawData
     * @param User|null $user
     * @return array
     */
    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;

        return array(
            'shipper' =>  [
                "address_line_1" => $shipper_address_line_1,
                "line_2" => isset($shipper_address_line_2) ? $shipper_address_line_2 :  " ",
                "line_3" => null,
                "street" => $shipper_street ?? $shipper_address_line_1,
                "city" => $shipper_city,
                "phone" => $shipper_phone,
                "email" => $shipper_email,
                "country_code" => "SA",
                "name" => $shipper_name,
                "postCode" => null,
                "state" => $shipper_district ?? $shipper_city,
                "company_name" => $shipper_company_name,

            ],
            'consignee' => [
                'name' => $consignee_name,
                'address' => $consignee_address_line_1,
                'street' => $consignee_street ?? $consignee_address_line_1,
                'state' => $consignee_district ?? $consignee_city,
                'postCode' => null,
                'email' => $consignee_email,
                'city'    => $consignee_city,
                'country_code' => $consignee_country_code,
                'phone' => $consignee_phone,
                "company_name" => $consignee_company_name,
                "address_line_1" => $consignee_address_line_1,
                "line_2" => isset($consignee_address_line_2) ? $consignee_address_line_2 : (isset($consignee_street) ? $consignee_street : " "),
                "line_3" => null,
            ],

            "totalQuantity" => strval(isset($number_of_pieces) ? $number_of_pieces : 1),
            'amount' => (int)$price,
            'awb_reference' => "$awb_reference",
            'description' => $description,
            'remarks' => $store_name . ", " . $order_number,
            'weight' => $weight,
            'number_of_pieces' => isset($number_of_pieces) ? $number_of_pieces : 1,
            'pieces' => $pieces ?? isset($number_of_pieces) ? $number_of_pieces : 1,
            //"description":"1137",
        );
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
