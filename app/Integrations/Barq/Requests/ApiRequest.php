<?php

declare(strict_types=1);

namespace App\Integrations\Barq\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;
use App\Traits\CarrierRequestTrait;

class ApiRequest implements RequestInterface
{
    use CarrierRequestTrait;


    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null) {}

    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        $payment_type = $payment_type == 'cc' ? 0 : 1;
        if (isset($shipped_items)) {
            $formated_items = array_map(fn($i) => [
                'sku' => $i['sku'],
                'serial_no' => $i['sku'],
                'name' => $i['name'],
                'color' => '',
                'brand' => '',
                'price' => $i['price'],
                'weight_kg' => $i['weight'] ?? 1,
                'qty' => $i['quantity'] ?? ($i['qty'] ?? 1),

            ], $shipped_items);
            return $items->sum('total');
        } else {
            $formated_items = [
                [
                    'sku' => '',
                    'serial_no' => '',
                    'name' => $description,
                    'color' => '',
                    'brand' => '',
                    'price' => $price ?? 0,
                    'weight_kg' => $weight,
                    'qty' => $number_of_pieces
                ],
            ];
        }

        return [
            'payment_type' => $payment_type,
            'shipment_type' => 'barq',
            'merchant_order_id' => "{$order_number}-$awb_reference",
            'invoice_total' => $price ?? 0,
            'customer_details' => [
                'first_name' => $consignee_name,
                'last_name' => $consignee_name,
                'country' => $consignee_country_code,
                'city' => $consignee_city,
                'mobile' => PhoneNumberService::get($consignee_phone),
                'address' => $consignee_address_line_1
            ],
            'products' => $formated_items,
            'destination' => [
                'latitude' => $consignee_latitude ?? null,
                'longitude' => $consignee_longitude ?? null
            ],
            'additional_data' => $this->rawData,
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
