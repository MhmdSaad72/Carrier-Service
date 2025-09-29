<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Enums;

enum OptionalRequiredPreventedEnum: string
{

    case OPTIONAL = 'optional';
    case REQUIRED = 'required';
    case PREVENTED = 'prevented';


    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }
    public static function is_required(string|bool|self|null $value): bool
    {
        return match (true) {
            $value === 'required' || $value === self::REQUIRED || $value === true => true,
            is_null($value) || $value === false  => false,
            default => false
        };
    }

    public static function is_optional(string|bool|self|null $value): bool
    {
        return match (true) {
            is_null($value) || $value === false  => false,
            $value === 'optional' || $value === self::OPTIONAL || $value === true => true,
            default => false
        };
    }

    public static function is_prevented(string|bool|self|null $value): bool
    {
        return match (true) {
            is_null($value) || $value === false || $value === 'prevented' || $value === self::PREVENTED => true,
            default => false
        };
    }
}
