<?php

declare(strict_types=1);

namespace App\Integrations;

use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\ResponseFormatters\TrackingResponseFormatter;
use App\Traits\CarrierAuthentication;

abstract class BaseShipmentService
{
    use CarrierAuthentication;

    protected $config;
    protected ShipmentResponseFormatter|TrackingResponseFormatter|array $formattedResponse;
    protected ?CarrierService $carrier_service;

    public function __construct(CarrierService|int|string|null $carrier_service = null)
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
        $this->config = $this->carrier_service?->service_config;
    }

    public function getResponseFormatter(): ShipmentResponseFormatter|TrackingResponseFormatter|array
    {
        return $this->formattedResponse;
    }


    /**
     * @param CarrierService|int|string $carrier_service
     * @return void
     */
    public function setService(int|string|CarrierService $carrier_service): void
    {
        $this->carrier_service = CarrierService::resolveInstance($carrier_service);
    }

    public function getRate(mixed $data, ...$params): float
    {
        return 0.0;
    }

    public function getPickupRate(mixed $data, ...$params): float
    {
        return 0.0;
    }
    public function getBranches($city = null, $country = null): array
    {
        return [];
    }
}
