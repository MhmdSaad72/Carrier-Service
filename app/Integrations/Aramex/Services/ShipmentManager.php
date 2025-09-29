<?php

declare(strict_types=1);

namespace App\Integrations\Aramex\Services;

use App\Integrations\BaseShipmentService;
use App\Models\CarrierService;

class ShipmentManager extends BaseShipmentService
{
    protected $driver;
    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->driver = $this->config['DRIVER'] ?? 'API';
    }
}
