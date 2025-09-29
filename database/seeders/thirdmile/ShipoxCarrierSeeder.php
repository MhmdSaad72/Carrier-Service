<?php

declare(strict_types=1);

namespace Database\Seeders\Thirdmile;

use App\Models\Carrier;
use App\Models\City;
use App\Traits\CarrierAuthentication;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Http;

class ShipoxCarrierSeeder extends Seeder
{
    use CarrierAuthentication;

    protected $config, $access_token;

    public function __construct()
    {
        $this->config = config("carriers-integration-configs.shipox");
        $this->access_token = $this->getAccessToken('data.id_token');
    }
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = $this->getCities();
        $carrierId = Carrier::where('carrier', 'third_mile')->first()?->id;
        foreach ($cities as  $shipox_city) {
            $city = $this->detectCity($shipox_city);
            DB::table('carrier_city')->updateOrInsert([
                'carrier_id' => $carrierId,
                'city_id' => $city->id,
            ], [
                'carrier_id' => $carrierId,
                'city_id' => $city->id,
                'city_name_en' => $city->name_en,
                'city_name_ar' => $city->name_ar,
                'applicable_for_pickup' => true,
                'remarks' => json_encode([
                    'source_city_id' => $shipox_city['id'],
                    'source_country_id' => 191,
                    'lat' => $shipox_city['lat'],
                    'lon' => $shipox_city['lon'],
                    'center_latitude' => $shipox_city['center_latitude'],
                    'center_longitude' => $shipox_city['center_longitude'],
                ]),
            ]);
        }
    }


    public function getCities(): array
    {
        try {
            $url = "{$this->config['base_url']}{$this->config['v2']}{$this->config['cities']}";
            $response = Http::acceptJson()
                ->withToken($this->access_token)
                ->get($url, ["country_id" => 191, 'size' => 500]);

            return $response->json('data.list');
        } catch (\Throwable $th) {
            return ['success' => false, 'errors' => ['message' => [$th->getMessage()]]];
        }
    }

    protected function detectCity($city): City
    {
        $cityValue = City::where('name_en', 'ILIKE', "%{$city['name']}%")
            ->orWhere('name_en', 'ILIKE', "%{$city['actual_place_name']}%")
            ->orWhere('name_ar', 'ILIKE', "%{$city['actual_place_name']}%")
            ->orWhereJsonContains('search_values', $city['name'])
            ->orWhereJsonContains('search_values', $city['actual_place_name'])?->first();

        if (!$cityValue) {
            $cityValue = City::create([
                'name_en' => $city['name'],
                'name_ar' => $city['name'],
                'search_values' => json_encode([$city['name'], $city['actual_place_name']])
            ]);
        }
        return $cityValue;
    }
}
