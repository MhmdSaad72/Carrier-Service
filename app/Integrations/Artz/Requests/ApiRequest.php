<?php

declare(strict_types=1);

namespace App\Integrations\Artz\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService;
use App\Models\City;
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
        extract($this->rawData);
        $shipmentType = $payment_type == 'cod' ? "COD" : "REGULAR";

        return [
            "email" => $this->config["email"],
            "password" => $this->config["password"],
            'pkg' => [
                "cod" => $price ? floatval($price) : 0,
                "notes" => "Order Number: {$order_number}"  . ($description ? " - {$description}" : ''),
                "invoiceNumber" => sprintf('%s-%d', Str::random(8), $order_number),
                "senderName" => $shipper_name,
                "receiverName" => $consignee_name,
                "businessSenderName" => $shipper_company_name,
                "senderPhone" => $shipper_phone,
                "receiverPhone" => $consignee_phone,
                "receiverPhone2" => "",
                "shipmentType" => $shipmentType,
                "quantity" => $number_of_pieces,
                "description" => "Order Number: {$order_number}"  . ($description ? " - {$description}" : ''),
                "toCollectFromReceiver" => $price ? floatval($price) : 0,
            ],
            "destinationAddress" => [
                "addressLine1" => $consignee_address_line_1,
                "cityId" => $this->resolveMatchingVillage($consignee_city_id)['cityId'],
                "villageId" => $this->resolveMatchingVillage($consignee_city_id)['villageId']
            ],
            "originAddress" => [
                "addressLine1" => $shipper_address_line_1,
                "addressLine2" => "",
                "cityId" => $this->resolveMatchingVillage($shipper_city_id)['cityId'],
                "villageId" => $this->resolveMatchingVillage($shipper_city_id)['villageId']
            ]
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

    protected function resolveMatchingVillage($cityId): array
    {
        $searchValuesJson = City::where('id', $cityId)->value('search_values');
        $targetKeywords = !empty($searchValuesJson) ? (is_array($searchValuesJson) ? $searchValuesJson : json_decode($searchValuesJson, true)) : [];
        $villageOptions = $this->getSourceCity($cityId, 'valliges') ?? [];
        $matchedVillage =  count($villageOptions) == 1 ? $villageOptions[0] : collect($villageOptions)->first(function ($v) use ($targetKeywords) {
            $match =  in_array($v['cityName'], $targetKeywords) || in_array($v['regionName'], $targetKeywords);
            if ($match) return true;

            foreach ($targetKeywords as $keyword) {
                if (str_contains($v['cityName'], $keyword)) return true;
                if (str_contains($v['regionName'], $keyword)) return true;
            }
            return false;
        });
        return [
            'cityId' => data_get($matchedVillage, 'cityId'),
            'villageId' => data_get($matchedVillage, 'id')
        ];
    }
}
