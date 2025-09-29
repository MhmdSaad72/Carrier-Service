<?php

declare(strict_types=1);

namespace App\Integrations\Shipox;

use App\Contracts\CSrvClientInterface;
use App\Integrations\ServiceClientAbstract;
use App\Integrations\Shipox\Services\CreateShipment;
use App\Integrations\Shipox\Services\TrackShipment;

class ShipoxServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = ShipoxServiceRequestFormatter::class;
}
