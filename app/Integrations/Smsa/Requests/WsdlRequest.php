<?php

declare(strict_types=1);

namespace App\Integrations\Smsa\Requests;

use App\Contracts\RequestInterface;

class WsdlRequest extends RequestManager implements RequestInterface
{
    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        $sentDate = now()->toDateString();
        $codAmt = isset($price) ? floatval($price) : 0;
        $base =  [
            'passKey' => $this->config['WSDL_PASSKEY'],
            'refNo' => $order_number . " - " . time(),
            'sentDate' => $sentDate,
            'idNo' => "$awb_reference",
            'cName' => $consignee_name,
            'cntry' => $consignee_country_code,
            'cCity' => $consignee_city,
            'cZip' => isset($consignee_postcode) ? $consignee_postcode : "",
            'cPOBox' => isset($consignee_postcode) ? $consignee_postcode : "",
            'cMobile' => $consignee_phone,
            'cTel1' => $consignee_phone,
            'cTel2' => $consignee_phone,
            'cAddr1' => $consignee_address_line_1,
            'cAddr2' => isset($consignee_address_line_2) ? $consignee_address_line_2 : (isset($consignee_district) ? $consignee_district : ' '),
            // 'shipType' => $this->desiredService, //'B02E24', //DLV, //F15E24
            'PCs' => $number_of_pieces,
            'cEmail' => $consignee_email ?? "",
            'carrValue' => "{$codAmt}",
            'carrCurr' => 'SAR',
            'codAmt' => "{$codAmt}",
            'weight' => "{$weight}",
            'custVal' => "{$codAmt}",
            'custCurr' => 'SAR',
            'insrAmt' => 0,
            'insrCurr' => "SAR",
            'itemDesc'  => $description,
            'prefDelvDate' => '',
            'gpsPoints' => '',
            'sName' => $shipper_name,
            'sContact' => $shipper_name,
            'sAddr1' => $shipper_address_line_1,
            'sAddr2' => isset($shipper_address_line_2) ? $shipper_address_line_2 : (isset($shipper_district) ? $shipper_district : ' '),
            'sCity' => $shipper_city,
            'sPhone' => $shipper_phone,
            'sCntry' => $shipper_country_code
        ];

        return array_merge($base, $this->getServicePayload());
    }

    public function getReturnRequestArray(): array
    {
        return $this->getRequestArray();
    }

    protected function getServicePayload(): array
    {
        $shipType = $this->carrier_service?->slug == 'smsa_dom_cold_stddlv_stdwt' ? 'F15E24' : 'DLV';
        return ['shipType' => $shipType];
    }
}
