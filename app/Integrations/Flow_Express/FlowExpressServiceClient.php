<?php

declare(strict_types=1);

namespace App\Integrations\Flow_Express;

use App\Contracts\CSrvClientInterface;
use App\Integrations\Flow_Express\Services\CreateShipment;
use App\Integrations\Flow_Express\Services\TrackShipment;
use App\Integrations\ServiceClientAbstract;

class FlowExpressServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = FlowExpressServiceRequestFormatter::class;
}
