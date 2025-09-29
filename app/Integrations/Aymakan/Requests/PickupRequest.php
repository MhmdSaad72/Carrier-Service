<?php

declare(strict_types=1);

namespace App\Integrations\Aymakan\Requests;

use App\Contracts\RequestInterface;

class PickupRequest implements RequestInterface
{

    public function __construct(protected array $rawData) {}

    public function getRequestArray(): array
    {
        foreach ($this->rawData as $k => $v) $$k = $v;
        return [
            "reference" => $awb,
            "pickup_date" => $pickup_date,
            "time_slot" => $time_slot,
            "city" => $collection_city,
            "contact_name" => $collection_name,
            "contact_phone" => $collection_phone,
            "address" => $collection_address,
            "shipments" => 1

        ];
    }

    public function getReturnRequestArray(): array
    {
        return [];
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }
}
