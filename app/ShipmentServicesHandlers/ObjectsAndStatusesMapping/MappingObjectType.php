<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\ObjectsAndStatusesMapping;


enum MappingObjectType: string
{
    case order_status = 'order_status';
    case shipment_status = 'shipment_status';
    case odd_order_status = 'odd_order_status';

    case tag = 'tag';

    case category = 'category';
}
