<?php

declare(strict_types=1);

namespace App\Integrations\IMile;

use App\Contracts\CSrvClientInterface;
use App\Integrations\IMile\Services\CreateShipment;
use App\Integrations\IMile\Services\TrackShipment;
use App\Integrations\ServiceClientAbstract;

class IMileServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = IMileServiceRequestFormatter::class;
}
