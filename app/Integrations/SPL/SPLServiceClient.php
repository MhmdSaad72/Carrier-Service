<?php

declare(strict_types=1);

namespace App\Integrations\SPL;

use App\Contracts\CSrvClientInterface;
use App\Integrations\ServiceClientAbstract;
use App\Integrations\SPL\Services\CreateShipment;
use App\Integrations\SPL\Services\TrackShipment;
use App\Integrations\SPL\Traits\SplTrait;

class SPLServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    use SplTrait;
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class =  TrackShipment::class;
    protected string $request_formatter_class = SPLServiceRequestFormatter::class;
}
