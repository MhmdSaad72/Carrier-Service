<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Collection;

interface CreateShipmentInterface
{
    public function setService(CarrierService|int|string $carrier_service): void;
    public function createShipmentOnly(array $data, ...$params);
    public function createReturnShipmentOnly(array $data, ...$params);
    public function createPickupOnly(array $data, ...$params);
    public function createPickupWithShipment(array $data, ...$params);
    public function createReturnPickupWithShipment(array $data, ...$params);
    public function getResponseFormatter(): ShipmentResponseFormatter|TrackingResponseFormatter|array;
    public function getRate($data, ...$params): float;
    public function getPickupRate($data, ...$params): float;
    public function getBranches($city = null, $country = null): array|Collection|null;
}
