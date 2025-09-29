<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress\Services;

use App\Integrations\BaseShipmentService;
use App\Integrations\JTExpress\Traits\JTExpressTrait;
use App\Models\CarrierService;


class ShipmentManager extends BaseShipmentService
{
    use JTExpressTrait;
    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
    }
}
