<?php

declare(strict_types=1);

namespace App\Integrations\Redbox\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Traits\CarrierRequestTrait;
use Hypervel\Support\Str;

class ApiRequest implements RequestInterface
{
    use CarrierRequestTrait;
    protected array $config = [];

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null)
    {
        $this->config = $this->carrier_service?->service_config ?? [];
    }

    public function getRequestArray(): array
    {
        return array_merge([
            "reference" => sprintf('%s-%d', Str::random(8), data_get($this->rawData, 'order_number')),
            "cod_amount" => data_get($this->rawData, 'cod_amount', 0),
            "cod_currency" => "SAR",
            "customer_name" => data_get($this->rawData, 'consignee_name'),
            "customer_phone" => data_get($this->rawData, 'consignee_phone'),
            "customer_address" => data_get($this->rawData, 'consignee_address_line_1'),
            "customer_address_coordinates" => [
                "lat" => data_get($this->rawData, 'consignee_latitude', 0),
                "lng" => data_get($this->rawData, 'consignee_longitude', 0)
            ],
            "customer_city" => data_get($this->rawData, 'consignee_city'),
            "customer_country" => data_get($this->rawData, 'consignee_country_code'),
            "customer_email" => data_get($this->rawData, 'consignee_email', ''),
            "from_platform" => "",
            "items" => $this->getItems(),
            "package_count" => data_get($this->rawData, 'number_of_pieces'),
            "point_id" => data_get($this->rawData, 'drop_off_branch_id'),
            "sender_address" => data_get($this->rawData, 'shipper_address_line_1'),
            "sender_email" => data_get($this->rawData, 'shipper_email', ''),
            "sender_name" => data_get($this->rawData, 'shipper_name'),
            "sender_phone" => data_get($this->rawData, 'shipper_phone'),
            "sender_city" => data_get($this->rawData, 'shipper_city'),
            "weight_unit" => "kg",
            "weight_value" => data_get($this->rawData, 'weight')
        ], $this->getPackageDimensions());
    }

    public function getReturnRequestArray(): array
    {
        return [
            'original_shipment_id' => data_get($this->rawData, 'carrier_remarks.shipment_id')
        ];
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    private function getItems(): array
    {
        $items = data_get(['shipped_items'], $this->rawData, []);
        return collect($items)->map(function ($item) {
            return [
                'name'        => data_get($item, 'name'),
                'quantity'    => data_get($item, 'qty'),
                'description' => data_get($item, 'description', ''),
                'unitPrice'   => data_get($item, 'price'),
                'currency'    => "SAR"
            ];
        })->toArray();
    }

    private function getPackageDimensions()
    {
        $height = data_get($this->rawData, 'height');
        $length = data_get($this->rawData, 'length');
        $width = data_get($this->rawData, 'width');

        if (empty($height) || empty($length) || empty($width)) {
            return [];
        }
        return [
            "dimension_height" => $height,
            "dimension_length" => $length,
            "dimension_unit" => "cm",
            "dimension_width" => $width,
        ];
    }
}
