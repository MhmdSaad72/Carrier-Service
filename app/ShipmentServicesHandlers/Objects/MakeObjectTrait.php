<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use Hypervel\Support\Arr;

trait MakeObjectTrait
{
    public static function make(object|array|string $value): self
    {
        $data = is_string($value) ? json_decode($value, true) : (is_object($value) ? (array) $value : $value);
        $rf = new \ReflectionClass(self::class);
        $params = ($rf->getConstructor())->getParameters();
        $paramsNames = array_map(fn($param) => $param->getName(), $params);
        $unnamedArgs = array_diff(array_keys($data), $paramsNames);

        $constructor_args = $unnamedParams = [];
        foreach ($paramsNames as $k => $p) {
            $param = $params[$k];
            $constructor_args[$k] = $data[$p] ?? ($param->isDefaultValueAvailable() ? $param->getDefaultValue() : null);
            if (!isset($data[$p]) && !$param->isOptional() && !$param->allowsNull()) {
                throw new \Exception("{$p} is required");
            }
        }

        if (!empty($unnamedArgs) && Arr::hasAny(array_flip($paramsNames), ['args', 'params', 'parameters', 'arguments'])) {
            $unnamedParams = array_map(fn($unnamedArg) => $data[$unnamedArg], $unnamedArgs);
        }
        return new self(...$constructor_args, ...$unnamedParams);
    }
}
