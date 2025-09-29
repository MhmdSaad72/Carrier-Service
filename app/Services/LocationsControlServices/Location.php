<?php

declare(strict_types=1);

namespace App\Services\LocationsControlServices;

use Hyperf\Contract\Arrayable;
use Hypervel\Support\Facades\Log;

class Location implements Arrayable
{
    public ?int $city_id = null;
    public ?string $city_name = null;
    public ?string $address = null;
    public ?string $country = null;
    public array $supported_cities = [];

    public function __construct(protected float $lat, protected float $long, array|object|null $params = [])
    {
        $this->setLocationDetails($params);
    }

    public static function make(mixed $coordinates): ?self
    {
        if (empty($coordinates)) return null;

        if ($coordinates instanceof self) return $coordinates;

        if (is_string($coordinates)) {
            $decoded = json_decode($coordinates);
            $coordinates = ($decoded !== null) ? $decoded : explode(',', $coordinates);
        }

        if (is_array($coordinates) || is_object($coordinates)) {
            $lat = floatval(data_get($coordinates, 0) ?? data_get($coordinates, 'lat') ?? data_get($coordinates, 'latitude'));
            $long = floatval(data_get($coordinates, 1) ?? data_get($coordinates, 'lng') ?? data_get($coordinates, 'long') ?? data_get($coordinates, 'longtitude'));
            //if(empty($lat) || empty($long) || $lat == 0 || $long == 0) dd($coordinates, $lat, $long);
            return new self($lat, $long, (is_array($coordinates) || is_object($coordinates)) ? $coordinates : []);
        }
        throw new \Exception('Coordinates must be an array or an object');
    }


    public function __invoke(): array
    {
        return $this->toArray();
    }

    public function toArray(): array
    {
        //$this->setLocationDetails();
        return [
            'lat' => $this->lat,
            'long' => $this->long,
            'city_name' => $this->city_name,
            'city_id' => $this->city_id,
            'address' => $this->address,
            'country' => $this->country,
            'supported_cities' => $this->supported_cities,
        ];
    }

    public function setLocationDetails(array|object|null $params = []): bool
    {
        try {

            if (!empty($params)) {

                $params = is_object($params) ? (array) $params : $params;
                if (isset($params['city_id'], $params['city_name'], $params['address'], $params['country'])) {
                    $this->city_id = $params['city_id'] ?? null;
                    $this->city_name = $params['city_name'] ?? null;
                    $this->address = $params['address'] ?? null;
                    $this->country = $params['country'] ?? null;
                    $this->supported_cities = $params['supported_cities'] ?? [];
                    return true;
                }
            }

            $details = LocationsAndRoutingService::getLocationDetails($this->lat, $this->long, false);

            if ($details['success']) {
                $this->city_id = $details['city_id'];
                $this->city_name = $details['city'];
                $this->address = $details['display_name'];
                $this->country = $details['country'] ?? null;
                $this->supported_cities = $details['supported_cities'];
            } else {
                $this->address = $details['display_name'] ?? 'غير معرف';
                $this->country = $details['country'] ?? null;
            }
            return true;
        } catch (\Throwable $e) {
            Log::error('Error while getting location details', [$e]);
            return false;
        }
    }

    public function getLat(): float
    {
        return $this->lat;
    }


    public function getLong(): float
    {
        return $this->long;
    }
}
