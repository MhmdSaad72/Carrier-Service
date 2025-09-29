<?php

declare(strict_types=1);

namespace App\Integrations\Aramex;

use App\Contracts\CSrvClientInterface;
use App\Integrations\Aramex\Services\CreateShipment;
use App\Integrations\Aramex\Services\TrackShipment;
use App\Integrations\Aramex\Traits\AramexClientTrait;
use App\Integrations\ServiceClientAbstract;
use App\Traits\CarrierCreateShipmentTrait;
use App\Traits\HttpResponse;

class AramexServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    use AramexClientTrait;
    use HttpResponse;
    use CarrierCreateShipmentTrait;

    protected string $driver;
    protected array $config;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = AramexServiceRequestFormatter::class;
}
