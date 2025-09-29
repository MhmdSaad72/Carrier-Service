<?php

declare(strict_types=1);

namespace App\Integrations\Barq;

use App\Contracts\CSrvClientInterface;
use App\Integrations\Barq\Services\CreateShipment;
use App\Integrations\Barq\Services\TrackShipment;
use App\Integrations\ServiceClientAbstract;

class BarqServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = BarqServiceRequestFormatter::class;
    public string $tracking_key = 'pickup_id'; // 'create' or 'track'
}
