<?php

declare(strict_types=1);

namespace App\Integrations\Naqel;

use App\Contracts\CSrvClientInterface;
use App\Integrations\Naqel\Services\CreateShipment;
use App\Integrations\Naqel\Services\TrackShipment;
use App\Integrations\ServiceClientAbstract;

class NaqelServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = NaqelServiceRequestFormatter::class;
}
