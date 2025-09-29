<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;


interface ShouldValidate
{
    public function validateObject($arr): void;
    public function validationRules(): array;
}
