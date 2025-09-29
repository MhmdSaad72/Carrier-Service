<?php

declare(strict_types=1);

use App\Traits\CarrierCitySeederTrait;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;

class ThirdMileSeeder extends Seeder
{
    use ResolvesCarrierCities, CarrierCitySeederTrait;
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $csvPath = __DIR__ . '/third_mile_cities.csv';
        $this->seedCarrierCities('third_mile', $csvPath);
    }
}
