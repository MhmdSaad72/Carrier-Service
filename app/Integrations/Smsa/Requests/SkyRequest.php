<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Requests;

use App\Contracts\RequestInterface;

class SkyRequest extends RequestManager implements RequestInterface
{

    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        return [
            'shipper' => [
                'name' => $shipper_name,
                'company_name' => $shipper_company_name,
                'address_line_1' => $shipper_address_line_1,
                'line_2' => ' ',
                'line_3' => ' ',
                'state' => ' ',
                'postcode' => ' ',
                'email' => ' ',
                'city'     => $shipper_city,
                'country_code' => $shipper_country_code,
                'phone' => $shipper_phone
            ],
            'consignee' => [
                'name' => $consignee_name,
                'company_name' => ' ',
                'address_line_1' => $consignee_address_line_1,
                'line_2' => ' ',
                'line_3' => ' ',
                'state' => ' ',
                'postcode' => ' ',
                'email' => $consignee_email,
                'city'    => $consignee_city,
                'country_code' => $consignee_country_code,
                'phone' => $consignee_phone,
            ],
            'amount' => (int)$price,
            'awb_reference' => "$awb_reference",
            'description' => $description,
            'remarks' => $store_name . ", " . $order_number,
            'weight' => $weight,
            'pieces' => $pieces ?? $number_of_pieces,
            'number_of_pieces' => $number_of_pieces,
        ];
    }
    public function getReturnRequestArray(): array
    {
        return $this->getRequestArray();
    }
}
