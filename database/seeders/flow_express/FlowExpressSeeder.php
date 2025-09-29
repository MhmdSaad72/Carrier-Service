<?php

declare(strict_types=1);

use App\Traits\CarrierCitySeederTrait;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;


class FlowExpressSeeder extends Seeder
{
    use ResolvesCarrierCities, CarrierCitySeederTrait;
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = __DIR__ . '/flow_express_cities.csv';
        $this->seedCarrierCities('flow_express', $csvPath);
    }
}
