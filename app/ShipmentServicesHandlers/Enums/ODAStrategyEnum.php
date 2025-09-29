<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Enums;

enum ODAStrategyEnum: string
{
    case ANOTHER_SRV_COVERAGE = 'another_service_coverage_same_price';
    case ANOTHER_SRV_COVERAGE_EXTRA_FEES = 'another_service_coverage_extra_fees';
    case EXTRA_FEES_LIMITED_DISTANCE = 'extra_fees_limited_distance';
    case EXTRA_FEES_UNLIMITED_DISTANCE = 'extra_fees_unlimited_distance';

    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }
}
