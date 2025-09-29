<?php

declare(strict_types=1);

namespace App\Integrations\JTExpress;

use App\Contracts\CSrvClientInterface;
use App\Integrations\JTExpress\Services\CreateShipment;
use App\Integrations\JTExpress\Services\TrackShipment;
use App\Integrations\ServiceClientAbstract;

class JTExpressServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = JTExpressServiceRequestFormatter::class;
}
