<?php


declare(strict_types=1);

namespace App\Integrations\Barq\Services;

use App\Integrations\BaseShipmentService;
use App\Models\CarrierService;

class ShipmentManager extends BaseShipmentService
{
    protected $headers;
    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->headers = ['Authorization' => $this->getAccessToken('token')];
    }
}
