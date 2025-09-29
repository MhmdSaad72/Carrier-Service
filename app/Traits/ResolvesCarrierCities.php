<?php

declare(strict_types=1);

namespace App\Traits;

use App\Handlers\CitySearchHandler;
use App\Models\Carrier;
use App\Models\CarrierCity;
use App\Models\City;
use App\Services\CityResolver;

trait ResolvesCarrierCities
{
    protected function resolveAndAttachCityToCarrier(
        ?string $cityNameEn,
        ?string $cityNameAr,
        Carrier $carrier,
        array $additionalInfo = []
    ) {
        $searchValues = data_get($additionalInfo, 'search_values', []);
        $parentCity = $this->findOrCreateCity($cityNameEn, $cityNameAr, $searchValues);
        $parentCity->refresh();
        $this->attachCityToCarrier($parentCity, $carrier, $cityNameEn, $cityNameAr, $additionalInfo);
        return $parentCity;
    }

    protected function findOrCreateCity(?string $cityNameEn, ?string $cityNameAr, array $searchValues): City
    {
        $candidates = clean_filter_array([$cityNameEn, $cityNameAr, ...$searchValues]);

        $city = collect($candidates)
            ->map(fn($name) => CityResolver::detectCitiesFromString(city_names: $name))
            ->first(fn($result) => $result !== null);

        $fallbackEn = $cityNameEn ?? $cityNameAr;
        $fallbackAr = $cityNameAr ?? $cityNameEn;
        if (!$city) {
            $cityVariants = $this->extractCityVariants([...$searchValues, $cityNameEn, $cityNameAr]);
            return City::create([
                'name_en' => $fallbackEn,
                'name_ar' => $fallbackAr,
                'search_values' => clean_filter_array($cityVariants),
            ]);
        }

        $existingSearchValues = is_array($city->search_values)
            ? $city->search_values
            : json_decode($city->search_values ?? '[]', true);

        $cityVariants = $this->extractCityVariants([...$existingSearchValues, ...$searchValues, $cityNameEn, $cityNameAr]);
        $city->update([
            'search_values' => clean_filter_array($cityVariants),
            'name_ar' => $this->resolveArabicName($city->name_ar, $cityNameAr),
        ]);

        return $city;
    }

    protected function attachCityToCarrier(
        City $city,
        $carrier,
        string $cityNameEn,
        string $cityNameAr,
        array $additionalInfo
    ): void {
        $remarks = data_get($additionalInfo, 'remarks');
        CarrierCity::updateOrCreate(
            [
                'carrier_id' => $carrier->id,
                'carrier_service_id' => data_get($additionalInfo, 'service_id'),
                'city_id' => $city->id,
                'country_id' => $city->country_id
            ],
            [
                'city_name_en' => $cityNameEn,
                'city_name_ar' => $cityNameAr,
                'remarks' => !is_null($remarks) ? (is_string($remarks) ? json_decode($remarks, true) : $remarks) : null,
                'region_entity' => data_get($additionalInfo, 'region_entity'),
                'is_shipper' => data_get($additionalInfo, 'is_shipper', true),
                'is_consignee' => data_get($additionalInfo, 'is_consignee', true),
                'applicable_for_pickup' => data_get($additionalInfo, 'applicable_for_pickup', true),
            ]
        );
    }

    protected function resolveArabicName(string $existingName, string $newName): string
    {
        if ($this->isArabic($existingName)) {
            return $existingName;
        }
        return $this->isArabic($newName) ? $newName : $existingName;
    }

    protected function isArabic(string $text): bool
    {
        return preg_match('/\p{Arabic}/u', $text) === 1;
    }

    public function extractCityVariants(array $rawInputs): array
    {
        $allVariants = collect($rawInputs)
            ->map(
                fn($input) => CitySearchHandler::make($input)
                    ->exactMatch()
                    ->normalize()
                    ->withoutPrefixes()
                    ->normalizeArabic()
                    ->removeDescriptors()
                    ->getVariations()
            )
            ->flatten()
            ->map(fn($variant) => trim($variant))
            ->filter()
            ->values();

        return $allVariants->all();
    }
}
