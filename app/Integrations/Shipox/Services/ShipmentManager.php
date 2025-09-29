<?php

declare(strict_types=1);

namespace App\Integrations\Shipox\Services;

use App\Integrations\BaseShipmentService;
use App\Models\CarrierService;

class ShipmentManager extends BaseShipmentService
{
    protected array $headers = [];

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->headers = ['Authorization' => "Bearer {$this->getAccessToken('data.id_token')}"];
    }
}
