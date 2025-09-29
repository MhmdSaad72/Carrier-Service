<?php

declare(strict_types=1);

use App\Initiators\SPL\SPLServiceInitiator;
use App\Integrations\SPL\Traits\SplTrait;
use App\Models\Branch;
use App\Models\Carrier;
use App\Models\CarrierCity;
use App\Models\CarrierService;
use App\Models\City;
use App\Services\CityResolver;
use App\Services\HttpClient;
use App\Traits\CarrierAuthentication;
use App\Traits\ResolvesCarrierCities;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Utils;
use GuzzleHttp\Psr7\Response;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\Cache;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Facades\Storage;

class SPLBranchesSeeder extends Seeder
{
    use CarrierAuthentication;
    use SplTrait;
    use ResolvesCarrierCities;

    protected ?string $access_token;


    public function __construct(protected ?array $config = null)
    {
        $this->config = $config ?? SPLServiceInitiator::serviceConfig();
        Cache::forget($this->config['token_cache_key']);
        $this->access_token = $this->getAccessToken('access_token', true);
    }

    public function run(): void
    {
        set_time_limit(0);
        $this->spl_cities();
        $this->getBranchesData();
        Artisan::call('db:seed', ['--path' => 'database/seeders/CitiesSearchValuesSeeder.php', '--force' => true]);
    }

    public function spl_cities(): void
    {
        set_time_limit(0);

        $spl = Carrier::resolveInstance('spl');
        $defaultServiceId = CarrierService::where('carrier_id', $spl->id)->first()?->id;

        $en_cities = $this->getCitiesByRegion('E', null);
        $ar_cities = $this->getCitiesByRegion('A', null);
        $ar_cities = collect($ar_cities);

        foreach ($en_cities as  $key => $city) {
            $cityNameEn = data_get($city, 'Name');
            $additionalInfo = [
                'service_id' => $defaultServiceId,
                'applicable_for_pickup' => false,
                'region_entity' => $city['GovernorateName'],
                'remarks' => [
                    'source_city_id' => $city['Id'],
                    'region_entity_en' => $city['GovernorateName'],
                ]
            ];
            $cityAr = $ar_cities->where('Id', $city['Id'])->first();
            if ($cityAr) {
                $cityNameAr = data_get($cityAr, 'Name');
                $additionalInfo['remarks']['region_entity_ar'] = $cityAr['GovernorateName'];
            }
            $this->resolveAndAttachCityToCarrier($cityNameEn, $cityNameAr ?? null, $spl, $additionalInfo);
        }
    }


    public function getBranchesData(): void
    {
        $failed_arr = [];

        try {
            $this->config = SPLServiceInitiator::serviceConfig();
            $this->access_token = $this->getAccessToken('access_token', true);
            set_time_limit(0);
            $spl = Carrier::resolveInstance('spl');
            $loop = 0;
            CarrierCity::query()->without('city')->where('carrier_id', $spl->id)->orderBy('city_id', 'asc')
                ->chunk(10, function ($cities) use (&$loop, &$failed_arr) {
                    $loop_ids = (clone $cities)->map(fn($c) => intval($c->remarks->source_city_id))->toArray();
                    $url = 'https://apibusiness.splonline.com.sa/api/ServiceProvider/GetPostalOfficeByCity';
                    $promises = [];
                    $client = HttpClient::new();
                    foreach ($cities as $city) {
                        $sourceCityId = $city->remarks->source_city_id ?? $city->remarks['source_city_id'] ?? null;
                        if ($sourceCityId) {
                            $promises[$sourceCityId] = $client->postAsync($url, ['GISCityId' => $sourceCityId]);
                        }
                    }
                    $responses = Utils::settle($promises)->wait();
                    $successfulResponses = array_filter($responses, function ($response) {
                        if ($response instanceof ConnectException) {
                            return false;
                        }

                        if (!isset($response['value']) || !($response['value'] instanceof Response)) {
                            return false;
                        }

                        $statusCode = $response['value']->getStatusCode();
                        if ($statusCode !== 200) {
                            return false;
                        }

                        try {
                            $body = $response['value']->getBody()->getContents();
                            $data = json_decode($body, true);
                            return !empty($data['OfficesList']);
                        } catch (\Exception $e) {
                            return false;
                        }
                    });

                    $arr = [];
                    foreach ($successfulResponses as $src_city_id => $r) {
                        $body = $r['value']->getBody()->getContents();
                        $data = json_decode($body, true);
                        $arr[$src_city_id] = collect($data['OfficesList'])->transform(function ($rec) use ($src_city_id, $cities) {
                            $rec['source_city_id'] = $src_city_id;
                            $rec['local_city_id'] = $cities->where(fn($c) => $c->remarks->source_city_id == $src_city_id)->first()?->city_id;
                            return $rec;
                        })->toArray();
                    }
                    if (!empty($arr)) {
                        Storage::disk('public')->put("spl_branches/" . time() . ".json", json_encode(array_values($arr), JSON_PRETTY_PRINT));
                    }
                    $loop++;
                    $failed_arr = array_merge($failed_arr, array_diff($loop_ids, array_keys($arr)));
                    sleep(10);
                });
        } catch (\Exception $e) {
            Log::critical('SPL Branches Seeder Error: ' . $e->getMessage());
            Log::critical('SPL Branches Failed Cities: ', $failed_arr);
        }
        Log::critical('SPL Branches Failed Cities: ', $failed_arr);
        if (!empty($failed_arr)) {
            $this->getBranchesDataFromArray($failed_arr);
        }
    }

    private function insertFromFiles()
    {
        try {
            $files = Storage::disk('local')->allFiles('spl_branches');
            $spl = Carrier::resolveInstance('spl');
            $localCountryId = localCountry()?->id;

            foreach ($files as $file) {
                try {
                    if (! (Storage::disk('local')->exists($file))) continue;
                    $arr = json_decode(Storage::disk('local')->get($file), true);
                    $arr = array_merge(...$arr);
                    $arr = array_filter($arr, fn($a) => ($a['OfficeID']) !== 0);

                    $inArr = array_map(fn($a) => [
                        'carrier_id' => $spl->id,
                        'city_id' =>  $a['local_city_id'],
                        'country_id' => $localCountryId,
                        'src_identifier' => ['type' => 'int', 'key' => 'OfficeID', 'value' => $a['OfficeID']],
                        'label_ar' => $a['OfficeNameAr'] ?? $a['OfficeNameEn'],
                        'label_en' => $a['OfficeNameEn'] ?? $a['OfficeNameAr'],
                        'api_data' => $a
                    ], $arr);
                    foreach ($inArr as $ins) {
                        $check = [
                            'carrier_id' => $ins['carrier_id'],
                            'city_id' => $ins['city_id'],
                            'label_ar' => $ins['label_ar'],
                            'label_en' => $ins['label_en']
                        ];
                        $branch = Branch::where($check)->first() ?? new Branch();
                        $branch->fill($ins);
                        $branch->save();
                    }
                } catch (\Exception $e) {
                    throw new \Exception("branches data file {$file}:  {$e->getMessage()}");
                }
            }
        } catch (\Exception $e) {
            Log::critical('SPL Branches Seeder Error: ' . $e->getMessage());
        }
    }

    private function getBranchesDataFromArray(array $cities_arr)
    {
        set_time_limit(0);
        sleep(10);
        $failed_arr = [];
        $run_arr = array_slice($cities_arr, 0, 50);
        foreach ($run_arr as $cities_chunk) {

            try {
                $this->config = SPLServiceInitiator::serviceConfig();
                $this->access_token = $this->getAccessToken('access_token', true);
                set_time_limit(0);
                $spl = Carrier::resolveInstance('spl');
                $loop = 0;
                CarrierCity::query()->without('city')->where('carrier_id', $spl->id)
                    ->whereJsonContains('remarks->source_city_id', $cities_chunk)
                    ->orderBy('city_id', 'asc')
                    ->chunk(10, function ($cities) use (&$loop, &$failed_arr) {
                        $loop_ids = (clone $cities)->map(fn($c) => intval($c->remarks->source_city_id))->toArray();
                        $promises = [];
                        $client = HttpClient::new();
                        $url = 'https://apibusiness.splonline.com.sa/api/ServiceProvider/GetPostalOfficeByCity';
                        foreach ($cities as $city) {
                            $sourceCityId = $city->remarks->source_city_id ?? $city->remarks['source_city_id'] ?? null;
                            if ($sourceCityId) {
                                $promises[$sourceCityId] = $client->postAsync($url, ['GISCityId' => $sourceCityId]);
                            }
                        }
                        $responses = Utils::settle($promises)->wait();
                        $successfulResponses = array_filter($responses, function ($response) {
                            if ($response instanceof ConnectException) {
                                return false;
                            }

                            if (!isset($response['value']) || !($response['value'] instanceof Response)) {
                                return false;
                            }

                            $statusCode = $response['value']->getStatusCode();
                            if ($statusCode !== 200) {
                                return false;
                            }

                            try {
                                $body = $response['value']->getBody()->getContents();
                                $data = json_decode($body, true);
                                return !empty($data['OfficesList']);
                            } catch (\Exception $e) {
                                return false;
                            }
                        });
                        $arr = [];
                        foreach ($successfulResponses as $src_city_id => $r) {
                            $body = $r['value']->getBody()->getContents();
                            $data = json_decode($body, true);
                            $arr[$src_city_id] = collect($data['OfficesList'])->transform(function ($rec) use ($src_city_id, $cities) {
                                $rec['source_city_id'] = $src_city_id;
                                $rec['local_city_id'] = $cities->where(fn($c) => $c->remarks->source_city_id == $src_city_id)->first()?->city_id;
                                return $rec;
                            })->toArray();
                        }
                        if (!empty($arr)) {
                            Storage::disk('local')->put("spl_branches/{$loop}.json", json_encode(array_values($arr), JSON_PRETTY_PRINT));
                        }
                        $loop++;
                        $failed_arr = array_merge($failed_arr, array_diff($loop_ids, array_keys($arr)));
                        sleep(10);
                    });
            } catch (\Exception $e) {
                Log::critical('SPL Branches Seeder Error: ' . $e->getMessage());
                Log::critical('SPL Branches Failed Cities: ', $failed_arr);
                // dd($e);
            }
        }
        Log::critical('SPL Branches Failed Cities: ', $failed_arr);
    }
}
