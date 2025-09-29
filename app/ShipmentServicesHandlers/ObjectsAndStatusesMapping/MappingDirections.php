<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\ObjectsAndStatusesMapping;


enum MappingDirections: string
{
    case Incoming = 'in';
    case Outgoing = 'out';
}
