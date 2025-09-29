<?php

declare(strict_types=1);

use App\Initiators\Barq\BarqServiceInitiator;
use App\Models\Carrier;
use App\Models\CarrierService;
use App\Models\City;
use App\Models\ServicableArea;
use App\Traits\CarrierAuthentication;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class BarqCarrierSeeder extends Seeder
{

    use CarrierAuthentication;

    public function __construct(protected ?array $config = null)
    {
        if (empty($this->config)) $this->config = BarqServiceInitiator::serviceConfig();
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            $carrier = Carrier::resolveInstance('barq');

            $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['active_cities']}";
            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => $this->getAccessToken('token')])
                ->get($url);

            if (!$response->ok()) throw new \Exception('Response Error: ' . json_encode($response->json(), JSON_PRETTY_PRINT));

            collect($response->json())->map(function ($value) use ($carrier) {
                $city = City::resolveInstance($value['name']);

                if (!$city) {
                    $city = City::updateOrCreate([
                        'name_en' => $value['name']
                    ], [
                        'name_en' => $value['name'],
                        'name_ar' => $value['name'],
                        'search_values' => json_encode([$value['name']])
                    ]);
                }

                DB::table('carrier_city')->updateOrInsert(
                    [
                        'carrier_id' => $carrier->id,
                        'city_id' => $city->id,
                    ],
                    [
                        'carrier_id' => $carrier->id,
                        'carrier_service_id' => $carrier->getDefaultService()?->id ?? null,
                        'city_id' => $city->id,
                        'city_name_en' => $value['name'],
                        'city_name_ar' => $value['name'],
                        'applicable_for_pickup' => true,
                        'remarks' => json_encode([
                            'source_city_id' => $value['id'],
                            'is_active' => $value['is_active'],
                            'code' => $value['code'],
                        ]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            });

            $this->seedServicableAreas();
            Artisan::call('db:seed', ['--path' => 'database/seeders/CitiesSearchValuesSeeder.php', '--force' => true]);
            Log::info('Barq Seeder has been executed successfully');
        } catch (\Throwable $th) {
            Log::error('ERROR - Barq Seeder: ', ['exception' => $th]);
        }
    }

    private function seedServicableAreas()
    {
        $ins_arr = BarqServiceInitiator::servicable_areas_data();
        $service = CarrierService::resolveInstance(BarqServiceInitiator::SERVICE_SLUG);
        $ins = array_map(fn($area) => ServicableArea::query()->updateOrCreate([
            'area_label' => $area['area_label'],
            'carrier_id' => $area['carrier_id'],
            'carrier_service_id' => $service->id,
        ], $area), $ins_arr);
    }
}
