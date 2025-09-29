<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\ResponseFormatters\TrackingResponseFormatter;

interface TrackShipmentInterface
{
    public function setService(CarrierService|int|string $carrier_service): void;
    public function trackShipment(string $awbNo, ...$params);
    public function getResponseFormatter(): ShipmentResponseFormatter|TrackingResponseFormatter|array;
}
