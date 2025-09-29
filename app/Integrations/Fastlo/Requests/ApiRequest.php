<?php

declare(strict_types=1);

namespace App\Integrations\Fastlo\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;

class ApiRequest implements RequestInterface
{

    public function __construct(protected array $rawData,  protected ?CarrierService $carrier_service = null) {}

    public function getRequestArray(): array
    {
       return [
            'request' => [
                'sender_address' => $this->getSenderAddress($this->rawData),
                'receiver_address' => $this->getReceiverAddress($this->rawData),
                'shipment_data' => $this->getShipmentData($this->rawData),
                'shipment_direction' => 'shipment',
            ]
        ];
    }

    public function getReturnRequestArray(): array
    {
        $tracking_number = data_get($this->rawData, 'tracking_number');
        return [
            'request' => [
                'tracknumber' => $tracking_number,
                'shipment_direction' => 'return',
            ]
        ];
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * Get sender address details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getSenderAddress(array $rawData): array
    {
        return [
            'use_default_address' => 0,
            'sender_name' => $rawData['shipper_name'],
            'sender_mobile1' => '0' . PhoneNumberService::preparePhone($rawData['shipper_phone'], $rawData['shipper_country_code']),
            'sender_mobile2' => '',
            'sender_country' => 'SA',
            'sender_city' => data_get($rawData, 'shipper_city'),
            'sender_area' => data_get($rawData, 'shipper_city'),
            'sender_street' => '',
            'sender_additional' => $rawData['shipper_address_line_1'],
            'sender_latitude' => data_get($rawData, 'shipper_latitude', 0),
            'sender_longitude' => data_get($rawData, 'shipper_longitude', 0),
            // "sender_short_address_code" => "REZA7529"
        ];
    }

    /**
     * Get receiver address details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getReceiverAddress(array $rawData): array
    {
        return [
            'receiver_name' => $rawData['consignee_name'],
            'receiver_mobile1' => '0' . PhoneNumberService::preparePhone($rawData['consignee_phone'], $rawData['consignee_country_code']),
            'receiver_mobile2' => '',
            'receiver_country' => 'SA',
            'receiver_city' => data_get($rawData, 'consignee_city'),
            'receiver_area' => data_get($rawData, 'consignee_city'),
            'receiver_street' => '',
            'receiver_additional' => $rawData['consignee_address_line_1'],
            'receiver_latitude' => data_get($rawData, 'consignee_latitude', 0),
            'receiver_longitude' => data_get($rawData, 'consignee_longitude', 0),
            // "receiver_short_address_code" => "REZA7529"
        ];
    }

    /**
     * Get shipment data details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getShipmentData(array $rawData): array
    {
        $number_of_pieces = firstKeyValue($rawData, ['pieces', 'number_of_pieces'], 1);
        $data = [
            'collect_cash_amount' => $rawData['payment_type'] === "cod" ? $rawData['price'] : 0,
            'number_of_pieces' => $number_of_pieces,
            'content_description' => $rawData['description'],
            'reference' => $rawData['awb_reference'],
            'refrigerated' => false,
            'weight_kg' => floatval($rawData['weight']),
        ];
        if (!isLiveApp()) {
            $data['mode'] = 'testing';
        }
        return $data;
    }
}
