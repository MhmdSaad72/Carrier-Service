<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Requests;

use App\Contracts\RequestInterface;
use App\Services\PhoneNumberService;

class PalletRequest extends RequestManager implements RequestInterface
{

    public function getRequestArray(): array
    {

        foreach ($this->rawData as $k => $v) $$k = $v;

        return [
            'CurrencyCode' => 'SAR',
            'ItemsValue' => $price ? (float) $price : 0.1, //Min: 0.1
            'NoOfPackages' => (int) $number_of_pieces, //Min:1 - Max:65
            'OrderReference' => $order_number . ' - ' . time(),
            'serviceTypeCode' => $this->config['service_code'],
            'Weight(KG)' => (float) $weight,
            'ContentDescription' => $description,
            'RecipientAddress' => $consignee_address_line_1,
            'RecipientCityName' => $consignee_city,
            'RecipientCountryCode' => $consignee_country_code,
            'RecipientName' => $consignee_name,
            'RecipientPhone' => PhoneNumberService::get($consignee_phone),
            'RecipientCompany' => $consignee_company_name,
            'SenderAddress' => $shipper_address_line_1,
            'SenderCityName' => $shipper_city,
            'SenderCountryCode' => $shipper_country_code,
            'SenderName' => $shipper_name,
            'SenderPhone' => PhoneNumberService::get($shipper_phone),
            'SenderCompany' => $shipper_company_name,
        ];
    }

    public function getReturnRequestArray(): array
    {
        return $this->getRequestArray();
    }
}
