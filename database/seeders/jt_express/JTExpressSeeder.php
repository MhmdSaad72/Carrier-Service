<?php

declare(strict_types=1);

use App\Traits\CarrierCitySeederTrait;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;

class JTExpressSeeder extends Seeder
{
    use ResolvesCarrierCities, CarrierCitySeederTrait;

    public function run(): void
    {
        $csvPath = __DIR__ . '/jt_cities.csv';
        $this->seedCarrierCities('jt_express', $csvPath);
    }
}
