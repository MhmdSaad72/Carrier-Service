<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\CarrierService;
use App\ResponseFormatters\ShipmentResponseFormatter;
use App\ResponseFormatters\TrackingResponseFormatter;
use Hypervel\Support\Collection;

interface CSrvClientInterface
{
    public function setService(CarrierService|int|string $carrier_service): void;

    public function setCreationData(array $data): void;

    public function handleCreationReq(...$params): self;

    public function createShipment(...$params): self;

    public function createReturnShipment(...$params): self;

    public function createPickupWithShipment(...$params): self;

    public function createPickupOnly(...$params): self;

    public function trackShipment(string $awb): self;

    public function getResponseFormatter(): ShipmentResponseFormatter|TrackingResponseFormatter|array;

    public function getPDFLabel(): ?string;

    public function getRate(mixed $data, ...$params): float;

    public function getPickupRate($data, ...$params): float;

    public function getBranches(array $params = []): array|Collection|null;

    public function getHandler(): CreateShipmentInterface|TrackShipmentInterface;

    public function getServiceLogo(): ?string;
}
