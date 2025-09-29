<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Branch;
use App\Models\City;

trait ResolvesCityBranches
{
    protected function attachBranchesToCity(
        ?City $city,
        array $branch,
        ?int $defaultServiceId,
        mixed $countryId = null,
        array $addressFields = ['region', 'city', 'district', 'street', 'postal_code', 'redbox_zone'],
        array $labelFields = ['label_ar' => 'host_name_ar', 'label_en' => 'host_name_en'],
        array $identifierConfig = ['type' => 'string', 'key' => 'id'] // You can override this per source
    ): void {

        if (!$city || empty($branch)) return;
        
        $address = collect($branch['address'] ?? [])
            ->only($addressFields)
            ->filter()
            ->implode('-');

        $labels = collect($labelFields)->mapWithKeys(function ($payloadKey, $dbKey) use ($branch, $city) {
            return [$dbKey => data_get($branch, $payloadKey, $city->{$dbKey})];
        })->toArray();

        $srcIdentifier = [
            'type' => $identifierConfig['type'] ?? 'string',
            'key' => $identifierConfig['key'] ?? 'id',
            'value' => data_get($branch, $identifierConfig['key'] ?? 'id'),
        ];

        Branch::updateOrCreate(
            [
                'carrier_id' => $this->carrier->id,
                'carrier_service_id' => $defaultServiceId,
                'city_id' => $city->id,
                ...$labels,
            ],
            [
                'country_id' => $countryId,
                'src_identifier' => $srcIdentifier,
                'location' => data_get($branch, 'location', []),
                'address' => $address,
                'api_data' => $branch,
            ]
        );
    }
}
