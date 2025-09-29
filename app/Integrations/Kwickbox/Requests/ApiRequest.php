<?php

declare(strict_types=1);

namespace App\Integrations\Kwickbox\Requests;

use App\Contracts\RequestInterface;
use App\Models\CarrierService as ModelsCarrierService;
use App\Models\User;
use Carbon\Carbon;
use Storageitsolutions\Carriers\Models\CarrierService;
use Storageitsolutions\CarriersIntegrations\Contracts\RequestFormatter;

class ApiRequest implements RequestInterface
{

    public function __construct(protected array $rawData, protected ?ModelsCarrierService $carrier_service = null) {}

    /**
     * @return array
     */
    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        $isProduction = isLiveApp();

        $start = Carbon::createFromTimeString('09:00');
        $end = Carbon::createFromTimeString('16:59');
        $pickupTime = today()->is('Friday')
            ? today()->addDay()->setTimeFromTimeString('09:00')
            : (now()->between($start, $end) ? now() : now()->addDay()->setTimeFromTimeString('09:00'));

        return array(
            'shipper' =>  [
                "name" => $shipper_name,
                "address_line_1" => $shipper_address_line_1,
                "line_2" => $shipper_address_line_2 ?? null,
                "city" => $shipper_city,
                "state" => $shipper_district ?? null,
                "postcode" => null,
                "country_code" => "SA",
                "phone" => $shipper_phone,
                "email" => null
            ],
            'consignee' => [
                "name" => $consignee_name,
                "address_line_1" => $consignee_address_line_1,
                "line_2" => $consignee_address_line_2 ?? null,
                "city" => $consignee_city,
                "state" => $consignee_district ?? null,
                "postcode" => null,
                "country_code" => $consignee_country_code,
                "phone" => $consignee_phone,
                "email" => $consignee_email ?? null,
            ],

            'amount' => (int)$price,
            "order_number" => mt_rand(10000, 99999) . "-{$order_number}",
            'description' => $description,
            'remarks' => $store_name . ", " . $order_number,
            'pieces' => $pieces ?? isset($number_of_pieces) ? $number_of_pieces : 1,
            'weight' => $weight,
            'mode' => $isProduction ? 'live' : 'sandbox ',
            'pickup_date' => $pickupTime->format('Y-m-d H:i')
        );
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
