<?php


declare(strict_types=1);

namespace App\Integrations\Redbox\Services;

use App\Integrations\BaseShipmentService;
use App\Integrations\Redbox\Traits\RedboxTrait;
use App\Models\CarrierService;

class ShipmentManager extends BaseShipmentService
{
    use RedboxTrait;
    protected array $headers;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->headers = $this->getAuthorization();
    }
}
