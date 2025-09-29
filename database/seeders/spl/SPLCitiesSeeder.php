<?php

declare(strict_types=1);

use App\Initiators\SPL\SPLServiceInitiator;
use App\Integrations\SPL\Traits\SplTrait;
use App\Models\Carrier;
use App\Models\CarrierService;
use App\Traits\CarrierAuthentication;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\Cache;
use Hypervel\Support\Facades\Log;

class SPLCitiesSeeder extends Seeder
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

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        set_time_limit(0);
        $this->spl_cities();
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

        foreach ($en_cities as  $city) {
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
            Log::info("Spl Cities resolveAndAttachCityToCarrier: ", [
                'cityNameEn' => $cityNameEn,
                'cityNameAr' => $cityNameAr ?? null,
                'spl' => $spl,
                'additionalInfo' => $additionalInfo
            ]);
            $this->resolveAndAttachCityToCarrier($cityNameEn, $cityNameAr ?? null, $spl, $additionalInfo);
        }
    }
}
