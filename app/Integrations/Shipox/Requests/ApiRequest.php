<?php

declare(strict_types=1);

namespace App\Integrations\Shipox\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Services\PhoneNumberService;
use App\Traits\CarrierRequestTrait;
use Hypervel\Support\Arr;

class ApiRequest implements RequestInterface
{
    use CarrierRequestTrait;

    public function __construct(protected array $rawData, protected ?CarrierService $carrier_service = null) {}

    public function getRequestArray(): array
    {
        $payment_type = Arr::get($this->rawData, 'payment_type');
        $price = Arr::get($this->rawData, 'price');
        $number_of_pieces = Arr::get($this->rawData, 'number_of_pieces');
        $order_number = Arr::get($this->rawData, 'order_number');

        $payer = $payment_type == 'cc' ? 'sender' : 'recipient';
        $paymentType = $payment_type == 'cod' ? 'CASH' : 'CREDIT_BALANCE';

        return [
            "sender_data" => $this->formatSenderData(),
            "recipient_data" => $this->formatRecipientData(),
            "dimensions" => $this->formatDimensions(),
            "package_type" => ["courier_type" => "3RD_MILE"],
            "charge_items" => $this->createChargeItems($payment_type, $price, $payer),
            "recipient_not_available" => 'do_not_deliver',
            "payment_type" => $paymentType,
            "payer" => $payer,
            "piece_count" => $number_of_pieces,
            "fragile" => true,
            "force_create" => true,
            "reference_id" => $order_number . "-" . time()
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

    private function createChargeItems(string $payment_type, float $price, string $payer): array
    {
        if ($payment_type == 'cod') {
            return [
                ["charge" => $price, "charge_type" => 'cod', 'payer' => $payer],
                ["charge" => '0', "charge_type" => 'service_custom', 'payer' => $payer]
            ];
        }

        return [['paid' => true, 'charge_type' => 'prepaid', 'charge' => '0']];
    }

    private function formatSenderData(): array
    {
        $shipper_city_id = Arr::get($this->rawData, 'shipper_city_id');
        return [
            "address_type" => "business",
            "name" => Arr::get($this->rawData, 'shipper_name'),
            "street" => Arr::get($this->rawData, 'shipper_address_line_1'),
            "country" => ["id" => $this->getSourceCity($shipper_city_id, 'source_country_id') ?? 191],
            "city" => ["id" => $this->getSourceCity($shipper_city_id)],
            "phone" => PhoneNumberService::get(Arr::get($this->rawData, 'shipper_phone'))
        ];
    }

    private function formatRecipientData(): array
    {
        return [
            "address_type" => "business",
            "name" => Arr::get($this->rawData, 'consignee_name'),
            "street" => Arr::get($this->rawData, 'consignee_address_line_1'),
            "city" => ["id" => $this->getSourceCity(Arr::get($this->rawData, 'consignee_city_id'))],
            "phone" => PhoneNumberService::get(Arr::get($this->rawData, 'consignee_phone'))
        ];
    }

    private function formatDimensions(): array
    {
        return [
            'weight' => Arr::get($this->rawData, 'weight'),
            "width" => 1,
            "length" => 1,
            "height" => 1,
            "unit" => "METRIC",
            "domestic" => false
        ];
    }
}
