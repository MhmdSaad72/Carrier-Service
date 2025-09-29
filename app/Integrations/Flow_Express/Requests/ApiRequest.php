<?php

declare(strict_types=1);

namespace App\Integrations\Flow_Express\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;
use App\Traits\CarrierAuthentication;
use Hypervel\Support\Str;

class ApiRequest implements RequestInterface
{
    use CarrierAuthentication;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null) {}

    public function getRequestArray(): array
    {
        return $this->buildRequestData(false);
    }

    public function getReturnRequestArray(): array
    {
        return $this->buildRequestData(true);
    }


    public function getRawData(): array
    {
        return $this->rawData;
    }

    protected function buildRequestData(bool $isReturn): array
    {
        $config = $this->carrier_service->service_config;
        $cod_amount = $this->rawData['payment_type'] === "cod" ? $this->rawData['price'] : 0;
        $number_of_pieces = firstKeyValue($this->rawData, ['pieces', 'number_of_pieces'], 1);
        $order_number = data_get($this->rawData, 'order_number');
        return [
            'consignments' => [
                [
                    'customer_code' => $config['customer_code'],
                    'reference_number' => '',
                    'service_type_id' => $isReturn ? 'RETURN_ONLY' : 'DELIVERY',
                    'consignment_type' => '',
                    'load_type' => '',
                    'description' => data_get($this->rawData, 'description'),
                    'cod_favor_of' => '',
                    'cod_collection_mode' => '',
                    'dimension_unit' => '',
                    'length' => 1,
                    'width' => 1,
                    'height' => 1,
                    'weight_unit' => 'kg',
                    'weight' => floatval($this->rawData['weight']),
                    'declared_value' => '',
                    'cod_amount' => $cod_amount,
                    'num_pieces' => $number_of_pieces,
                    'customer_reference_number' =>  sprintf('%s-%d', Str::random(8), $order_number ?? ''),
                    'is_risk_surcharge_applicable' => true,
                    'expected_delivery_date' => '',
                    'scheduled_at' => '',
                    'delivery_time_slot_start' => '',
                    'delivery_time_slot_end' => '',
                    'origin_details' => $this->getOriginDetails($this->rawData),
                    'destination_details' => $this->getDestinationDetails($this->rawData),
                    'return_details' => [
                        'name' => $this->rawData['shipper_name'],
                        'phone' => PhoneNumberService::get($this->rawData['shipper_phone'], $this->rawData['shipper_country_code']),
                        'alternate_phone' => '',
                        'address_line_1' => $this->rawData['shipper_address_line_1'],
                        'address_line_2' => data_get($this->rawData, 'shipper_address_line_2', ''),
                        'pincode' => '',
                        'city' => data_get($this->rawData, 'shipper_city'),
                        'state' => '',
                        'latitude' => '',
                        'longitude' => ''
                    ],
                    'pieces_detail' => []

                ]
            ]

        ];
    }

    /**
     * Get sender address details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getOriginDetails(array $rawData): array
    {
        return [
            'name' => $rawData['shipper_name'],
            'phone' => PhoneNumberService::get($rawData['shipper_phone'], $rawData['shipper_country_code']),
            'alternate_phone' => '',
            'address_line_1' => $rawData['shipper_address_line_1'],
            'address_line_2' => data_get($rawData, 'shipper_address_line_2', ''),
            'pincode' => '',
            'city' => data_get($rawData, 'shipper_city'),
            'state' => '',
            'latitude' => data_get($rawData, 'shipper_latitude', ''),
            'longitude' => data_get($rawData, 'shipper_longitude', '')
        ];
    }

    /**
     * Get receiver address details.
     *
     * @param array $rawData
     * @return array
     */
    protected function getDestinationDetails(array $rawData): array
    {
        return [
            'name' => $rawData['consignee_name'],
            'phone' => PhoneNumberService::get($rawData['consignee_phone'], $rawData['consignee_country_code']),
            'alternate_phone' => '',
            'address_line_1' => $rawData['consignee_address_line_1'],
            'address_line_2' => data_get($rawData, 'consignee_address_line_2', ''),
            'pincode' => '',
            'city' => data_get($rawData, 'consignee_city'),
            'state' => '',
            'latitude' => data_get($rawData, 'consignee_latitude', ''),
            'longitude' => data_get($rawData, 'consignee_longitude', '')
        ];
    }
}
