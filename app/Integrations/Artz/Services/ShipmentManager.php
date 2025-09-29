<?php


declare(strict_types=1);

namespace App\Integrations\Artz\Services;

use App\Integrations\BaseShipmentService;
use App\Models\CarrierService;
use SoapClient;

class ShipmentManager extends BaseShipmentService
{
    protected array $headers;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        parent::__construct($carrier_service);
        $this->headers = ['company-id' => data_get($this->config, 'company-id')];
    }

    protected function buildUrl(string $endpoint): string
    {
        return "{$this->config['base_url']}{$endpoint}";
    }
}
