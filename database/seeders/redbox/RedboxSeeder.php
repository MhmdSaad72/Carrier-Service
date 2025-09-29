<?php

declare(strict_types=1);

use App\Initiators\Redbox\RedboxServiceInitiator;
use App\Integrations\Redbox\Traits\RedboxTrait;
use App\Models\Carrier;
use App\Models\City;
use App\Traits\ResolvesCarrierCities;
use App\Traits\ResolvesCityBranches;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Artisan;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;

class RedboxSeeder extends Seeder
{
    use RedboxTrait, ResolvesCarrierCities, ResolvesCityBranches;

    protected $config;
    protected ?Carrier $carrier;

    public function __construct()
    {
        $this->config = RedboxServiceInitiator::serviceConfig();
        $this->carrier = Carrier::where('carrier', RedboxServiceInitiator::CARRIER_NAME)->first();
    }
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {

            $carrier = Carrier::where('carrier', 'redbox')->first();

            $cities = $this->getCities();
            $this->processCity($carrier, $cities);
            Artisan::call('db:seed', ['--path' => 'database/seeders/CitiesSearchValuesSeeder.php', '--force' => true]);
        } catch (\Throwable $th) {
            Log::error('ERROR - Redbox Express Seeder: ', ['exception' => $th]);
        }
    }

    private function processCity(Carrier $carrier, array $cities)
    {
        $defaultService = $carrier?->getDefaultService()?->id;
        collect($cities)->map(function ($city)  use ($carrier, $defaultService) {
            $localCity = $this->resolveAndAttachCityToCarrier($city['en'], $city['ar'], $carrier, ['service_id' => $defaultService]);
            $points = $this->fetchCityPoints($city['code']);
            Log::info('Redbox seeder Issue: ', ['localCity' => $localCity, 'city' => $city, 'points' => $points]);
            $this->attachCityBranches($localCity, $points, $defaultService);
        });
    }

    protected function getCities(): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders($this->getAuthorization())
                ->get($this->getCitiesUrl('SA'));

            Log::info('Redbox Cities Response: ', $response->json());
            return $response->json('cities', []);
        } catch (\Throwable $th) {
            Log::error('RedBox Cities Fetch Error', ['exception' => $th]);
            return [];
        }
    }

    private function fetchCityPoints(string $cityCode): array
    {
        return Http::acceptJson()
            ->withHeaders($this->getAuthorization())
            ->get($this->pointsByCityUrl($cityCode))
            ->json('points', []);
    }

    private function attachCityBranches(City $localCity, array $points, ?int $defaultServiceId): void
    {
        collect($points)->each(function ($branchPayload) use ($localCity, $defaultServiceId) {
            $this->attachBranchesToCity(
                city: $localCity,
                branch: $branchPayload,
                defaultServiceId: $defaultServiceId,
                countryId: $localCity?->country_id,
                identifierConfig: [
                    'type' => 'string',
                    'key' => 'id',
                ]
            );
        });
    }
}
