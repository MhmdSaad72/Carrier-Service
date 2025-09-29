<?php

declare(strict_types=1);

namespace App\Services;

use App\Handlers\CitySearchHandler;
use App\Models\CarrierService;
use App\Models\City;
use App\Models\Country;
use Hyperf\Collection\Collection;
use Hypervel\Support\Facades\DB;

class CityResolver
{
    public static function getCityForCarrierValueFromStr(?string $city_name, ?string $serviceSlug): array
    {
        $city = self::detectCitiesFromString($city_name);
        return self::getCityForCarrierValueFromCity($city, $serviceSlug);
    }

    public static function detectCitiesFromString(
        array|string|null $city_names,
        bool $asCollection = false,
        array $keys = ['*'],
        mixed $country = null
    ): Collection|City|array|null {

        if (empty($city_names)) {
            return $asCollection ? collect() : null;
        }
        $country =  Country::resolveInstance($country);
        $cityNames = is_string($city_names) ? [$city_names] : $city_names;

        $allTerms = collect($cityNames)
            ->flatMap(
                fn($name) => CitySearchHandler::make($name)
                    ->exactMatch()
                    ->normalize()
                    ->withoutPrefixes()
                    ->normalizeArabic()
                    ->removeDescriptors()
                    ->getVariations()
            )
            ->map(fn($term) => strtolower(trim($term)))
            ->unique()
            ->values()
            ->all();

        if ($asCollection) {
            return self::searchCitiesAsCollection($allTerms, $keys, $country);
        }
        return self::searchFirstMatchingCity($allTerms, $keys, $country);
    }

    protected static function searchCitiesAsCollection(array $terms, array $columns, mixed $country): Collection
    {
        if (empty($terms)) return collect();

        return City::query()
            ->select($columns)
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $query->orWhere(function ($q) use ($term) {
                        $q->whereRaw("LOWER(search_values::text)::jsonb @> ?::jsonb", [json_encode([$term])])
                            ->orWhereRaw("LOWER(name_en) = ?", [$term])
                            ->orWhereRaw("LOWER(name_ar) = ?", [$term]);
                    });
                }
            })
            ->when($country, fn($query) => $query->where('country_id', $country->id))
            ->get()
            ->unique('id')
            ->values();
    }

    protected static function searchFirstMatchingCity(array $terms, array $columns, mixed $country): City|null
    {
        if (empty($terms)) return null;

        return City::query()
            ->select($columns)
            ->where(function ($query) use ($terms) {
                foreach ($terms as $term) {
                    $query->orWhere(function ($q) use ($term) {
                        $q->whereRaw("LOWER(search_values::text)::jsonb @> ?::jsonb", [json_encode([$term])])
                            ->orWhereRaw("LOWER(name_en) = ?", [$term])
                            ->orWhereRaw("LOWER(name_ar) = ?", [$term]);
                    });
                }
            })
            ->when($country, fn($query) => $query->where('country_id', $country->id))
            ->first();
    }

    public static function getCityForCarrierValueFromCity(?City $city, ?string $serviceSlug): array
    {
        $service = CarrierService::resolveInstance($serviceSlug);
        if (empty($city) || empty($service)) return ['city' => null, 'city_id' => null];

        $cityName = DB::table('carrier_city')
            ->where('carrier_service_id', $service->id)
            ->where('city_id', $city->id)
            ->value('city_name_en');
        return [
            'city' => $cityName,
            'city_id' => $cityName ? $city->id : null,
        ];
    }

    public static function isPairableCitiesForCarrier(null|int|City $fromCity, null|int|City $toCity, null|string|int|CarrierService $service): bool
    {
        $service = CarrierService::resolveInstance($service);
        if (empty($service) || is_null($fromCity) || is_null($toCity)) return false;

        $originId = $fromCity instanceof City ? $fromCity->id : $fromCity;
        $destinationId = $toCity instanceof City ? $toCity->id : $toCity;

        $results = DB::table('carrier_city')
            ->where('carrier_service_id', $service->id)
            ->whereIn('city_id', [$originId, $destinationId])
            ->where(function ($query) {
                $query->where('is_shipper', 1)
                    ->orWhere('is_consignee', 1);
            })
            ->get()
            ->groupBy('city_id');

        $hasShipper = $results->get($originId)?->contains('is_shipper', 1) ?? false;
        $hasConsignee = $results->get($destinationId)?->contains('is_consignee', 1) ?? false;
        return $hasShipper && $hasConsignee;
    }
}
