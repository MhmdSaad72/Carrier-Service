<?php

declare(strict_types=1);

namespace App\Integrations\Naqel\Traits;

use Hypervel\Support\Facades\Log;

trait NaqelTrait
{
    protected function initClientInfo(array $data, $initFor = 'create'): array
    {
        if ($initFor == 'create') {
            return [
                'ClientAddress' => [
                    'PhoneNumber' => data_get($data, 'shipper_phone'),
                    'NationalAddress' => data_get($data, 'shipper_address_line_1'),
                    'Fax' => data_get($data, 'shipper_phone'),
                    'Latitude' => data_get($data, 'shipper_latitude'),
                    'Longitude' => data_get($data, 'shipper_longitude'),
                    'ShipperName' => data_get($data, 'shipper_name'),
                    'FirstAddress' => data_get($data, 'shipper_address_line_1'),
                    'Location' => data_get($data, 'shipper_city'),
                    'CountryCode' =>  'KSA',
                    'CityCode' => $this->getSourceCity(data_get($data, 'shipper_city_id'), 'code') ?? 'YNB',
                ],
                'ClientContact' => [
                    'Name' => data_get($data, 'store_name'),
                    'Email' => data_get($data, 'shipper_email'),
                    'PhoneNumber' => data_get($data, 'shipper_phone'),
                    'MobileNo' => data_get($data, 'shipper_phone'),
                ],
                'ClientID' => (int)$this->config['CLIENT_ID'],
                'Password' => $this->config['PASSWORD'],
                'Version' => $this->config['VERSION'],
            ];
        }
        return [
            'ClientAddress' => [
                'PhoneNumber' => data_get($data, 'shipper_phone'),
                'FirstAddress' => data_get($data, 'shipper_address_line_1'),
                'CountryCode' => 'KSA',
                'CityCode' => $this->getSourceCity(data_get($data, 'shipper_city_id'), 'code'),
            ],
            'ClientContact' => [
                'Name' => data_get($data, 'store_name'),
                'PhoneNumber' => data_get($data, 'shipper_phone')
            ],
            'ClientID' => (int)$this->config['CLIENT_ID'],
            'Password' => $this->config['PASSWORD'],
            'Version' => $this->config['VERSION'],
        ];
    }
}
