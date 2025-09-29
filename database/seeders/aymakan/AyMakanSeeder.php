<?php

declare(strict_types=1);

use App\Initiators\Aymakan\AymakanServiceInitiator;
use App\Models\Carrier;
use App\Traits\CarrierAuthentication;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class AyMakanSeeder extends Seeder
{
    use CarrierAuthentication, ResolvesCarrierCities;

    protected $config;

    public function __construct()
    {
        $this->config = AymakanServiceInitiator::serviceConfig();
    }
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {

            $carrier = Carrier::where('carrier', 'aymakan')->first();
            $url = "{$this->config['base_url']}{$this->config['v']}{$this->config['cities']}";
            DB::table('carrier_city')->where('carrier_id', $carrier->id)->delete();

            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => $this->getAccessToken('user_data.api_token')])
                ->get($url);
            $data = $response->json('data.cities');

            if (!$response->ok()) throw new \Exception("Response Error: " . json_encode($data, JSON_PRETTY_PRINT));

            foreach ($data as  $value) {
                try {
                    if ($value['tier'] == 'tier4') continue;
                    $this->processCity($value, $carrier);
                } catch (\Throwable $e) {
                    Log::error('ERROR - AyMakan Seeder Failed Value: ', ['exception' => $e, 'value' => $value]);
                    continue;
                }
            }
            Artisan::call('db:seed', ['--path' => 'database/seeders/CitiesSearchValuesSeeder.php', '--force' => true]);
        } catch (\Throwable $th) {
            Log::error('ERROR - AyMakan Seeder: ', ['exception' => $th]);
        }
    }

    private function processCity(mixed $value, $carrier)
    {
        $defaultService = $carrier?->getDefaultService()?->id ?? null;
        $cityEn = data_get($value, 'city_en');
        $cityAr = data_get($value, 'city_ar');
        $this->resolveAndAttachCityToCarrier($cityEn, $cityAr, $carrier, ['service_id' => $defaultService]);
    }
}
