<?php

declare(strict_types=1);

namespace App\Integrations\Smsa;

use App\Integrations\ServiceClientAbstract;
use App\Integrations\Smsa\Services\CreateShipment;
use App\Integrations\Smsa\Services\TrackShipment;

class SmsaServiceClient extends ServiceClientAbstract
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = SmsaServiceRequestFormatter::class;
}
