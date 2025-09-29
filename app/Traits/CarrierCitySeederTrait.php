<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Carrier;
use App\Models\CarrierService;
use App\Services\CsvLoader;
use Hypervel\Support\Facades\Log;

trait CarrierCitySeederTrait
{
    public function seedCarrierCities(string $carrierName, string $csvRelativePath, ?string $serviceSlug = null): void
    {
        $carrier = Carrier::where('carrier', $carrierName)->first();
        $serviceId = !empty($serviceSlug) ? CarrierService::resolveInstance($serviceSlug)?->id : null;
        $defaultService = $serviceId ?? $carrier?->getDefaultService()?->id;

        $rows = CsvLoader::fromPath($csvRelativePath);
        $chunks = array_chunk($rows, 1000);
        $count = 0;
        foreach ($chunks as $chunk) {
            foreach ($chunk as $row) {
                $count++;
                Log::info('Count ' . $count, [$row]);
                [$nameAr, $nameEn, $isShipper, $isConsignee, $remarks, $apForPickup, $searchValues] = $row;

                $this->resolveAndAttachCityToCarrier($nameEn, $nameAr, $carrier, [
                    'search_values' => is_array($searchValues) ? $searchValues : json_decode($searchValues, true),
                    'service_id' => $defaultService,
                    'is_shipper' => $isShipper,
                    'is_consignee' => $isConsignee,
                    'applicable_for_pickup' => $apForPickup,
                    'remarks' => !empty($remarks) ? $remarks : null
                ]);
            }
        }
        Log::info('fjhdsgfjhsgdfjhdsfg: ', [$count]);
    }
}
