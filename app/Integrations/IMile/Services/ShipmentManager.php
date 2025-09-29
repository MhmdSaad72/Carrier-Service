<?php

declare(strict_types=1);

namespace App\Integrations\IMile\Services;

use App\Integrations\BaseShipmentService;
use App\Models\CarrierService;


class ShipmentManager extends BaseShipmentService
{
    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
    }

    /**
     * Build the full URL for the API request.
     *
     * @param string $endpoint
     * @return string
     */
    protected function buildUrl(string $endpoint): string
    {
        return "{$this->config['base_url']}{$endpoint}";
    }
}
