<?php

declare(strict_types=1);

namespace App\Integrations\Redbox;

use App\Contracts\CSrvClientInterface;
use App\Integrations\Redbox\Services\CreateShipment;
use App\Integrations\Redbox\Services\TrackShipment;
use App\Integrations\ServiceClientAbstract;

class RedboxServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = RedboxServiceRequestFormatter::class;
}
