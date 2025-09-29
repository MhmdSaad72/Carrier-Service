<?php

declare(strict_types=1);

use App\Initiators\Smsa\SmsaR2RServiceInitiator;
use App\Initiators\Smsa\SmsaServiceInitiator;
use App\Models\Branch;
use App\Models\Carrier;
use App\Models\CarrierService;
use App\Models\City;
use App\Services\CityResolver;
use App\Services\LocationsControlServices\CityService;
use App\Services\LocationsControlServices\Location;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;

class SMSABranchesSeeder extends Seeder
{

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->getBranchesData();
    }

    public function getBranchesData(): void
    {
        set_time_limit(0);
        try {
            ### SMSA BRANCHES
            $conf = SmsaServiceInitiator::serviceConfig();
            $service = CarrierService::resolveInstance(SmsaR2RServiceInitiator::SERVICE_SLUG);
            $carrier = Carrier::resolveInstance('smsa');
            $url = "{$conf['base_url']}/api/lookup/smsaoffices";
            $headers = [$conf['api_key_name'] => $conf['api_key_val']];
            $branches = Http::acceptJson()->withHeaders($headers)->get($url);
            $check_failed_cities = [];
            if ($branches->successful()) {
                $branches = $branches->json();
                $localCountryId = localCountry()?->id;

                $insArr = array_map(function ($a) use ($service, $localCountryId, $carrier) {
                    $ins = [];
                    try {
                        if (!empty($a['coordinates'])) {
                            $location = Location::make($a['coordinates']);
                            if ($location instanceof Location) {
                                $loc_arr = $location->toArray();
                                if (!$loc_arr['country'] || !Str::contains($loc_arr['country'], ['sa', 'سعود'], true)) {
                                    return false;
                                }
                            }
                        }
                        $cityId = CityResolver::detectCitiesFromString(city_names: $a['cityName'], keys: ['id'])?->id;
                        if (!empty($cityId)) {
                            $loc_arr['city_id'] = $cityId;
                        } else {
                            $cityId = $loc_arr['city_id'] ?? null;
                        }
                        if (empty($cityId)) {
                            Log::error("SMSABranchesSeeder - get branches - city not found - {$a['cityName']}", [$a]);
                            return false;
                        }
                        $city = City::find($cityId);
                        $ins = [
                            'country_id' => $localCountryId,
                            'src_identifier' => ['type' => 'int', 'key' => 'code', 'value' => $a['code']],
                            'location' => $loc_arr ?? null,
                            'address' => $a['address'] ?? ($location?->address ?? null),
                            'api_data' => $a
                        ];
                        $check = [
                            'carrier_id' => $carrier->id,
                            'carrier_service_id' => $service?->id,
                            'city_id' =>  $city->id,
                            'label_ar' => $a['addressAR'] ?? $a['cityName'],
                            'label_en' => $a['address'] ?? $a['cityName'],
                        ];

                        Branch::query()->updateOrCreate($check, $ins);
                        return true;
                    } catch (\Throwable $e) {
                        Log::error("SMSA Branch Inertion Failed: {$e->getMessage()}", [$e]);
                        return false;
                    }
                }, $branches);
            }
        } catch (\Exception $e) {
            Log::critical('SMSA Branches Seeder Error: ' . $e->getMessage());
        }
    }
}
