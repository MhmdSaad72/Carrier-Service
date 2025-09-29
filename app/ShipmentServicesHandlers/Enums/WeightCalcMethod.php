<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Enums;

enum WeightCalcMethod: string
{
    case ACTUAL_KG = 'actual';

    case VOLUMETRIC = 'volumetric';

    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }
}
