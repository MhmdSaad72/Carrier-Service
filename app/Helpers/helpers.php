<?php

declare(strict_types=1);

use App\Models\Country;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappingDirections;
use App\ShipmentServicesHandlers\ObjectsAndStatusesMapping\MappingObjectType;
use Hypervel\Support\Arr;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\Cache;
use Hypervel\Support\Facades\Config;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;

if (!function_exists('getMapObject')) {
    function getMapObject($statusMappingObject, $objectType = 'shipment_status', $isIncoming = true): array
    {
        $objType = MappingObjectType::from($objectType)?->value;
        return [
            'direction'    => $isIncoming ? MappingDirections::Incoming->value : MappingDirections::Outgoing->value,
            'object_type'  => $objType ?? MappingObjectType::shipment_status->value,
            'map_obj'      => array_map(fn($o) => $o->toArray(), $statusMappingObject)
        ];
    }
}

if (!function_exists('firstKeyValue')) {
    function firstKeyValue(mixed $array, array $keys, mixed $default = null)
    {
        return collect($keys)
            ->map(fn($key) => Arr::get($array, $key))
            ->first(fn($value) => !is_null($value), $default);
    }
}

if (!function_exists('localCountry')) {
    function localCountry(?string $app_name = 'bolesa'): ?Country
    {
        $servedCountry = Config::get("core_settings.{$app_name}.served_country", 'SA');
        return Cache::has('localCountry')
            ? Cache::get('localCountry')
            : Cache::rememberForever('localCountry', fn() => Country::where('iso_2', $servedCountry)->first());
    }
}

if (!function_exists('initSoapClient')) {
    function initSoapClient($url)
    {
        try {
            $contextOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $sslContext = stream_context_create($contextOptions);

            $params =  array(
                'trace' => 1,
                'exceptions' => true,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'stream_context' => $sslContext
            );

            return new \SoapClient($url, $params);
        } catch (\Throwable $e) {
            //var_dump($e);
            //die($e);
            return false;
        }
    }

    if (!function_exists('clean_filter_array')) {
        function clean_filter_array(array $arr): array
        {
            return array_values(array_unique(array_filter($arr)));
        }
    }

    if (!function_exists('isLiveApp')) {
        function isLiveApp(): bool
        {
            return config('app.is_live_app', false);
        }
    }
    if (!function_exists('runSeederByClass')) {
        function runSeederByClass(?string $path = null, ?string $prefix = null)
        {
            $path = !is_null($prefix) && $prefix === 'database' ? "database/seeders/{$path}.php" : $path;
            if ($path) {
                Artisan::call('db:seed', ['--path' => $path, '--force' => true]);
                Log::info('Seeder executed', ['path' => $path]);
            } else {
                Log::warning('Seeder path resolution failed', ['path' => $path]);
            }
        }
    }
}
