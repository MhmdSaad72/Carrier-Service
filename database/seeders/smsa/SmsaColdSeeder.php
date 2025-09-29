<?php

declare(strict_types=1);

use App\Traits\CarrierCitySeederTrait;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;


class SmsaColdSeeder extends Seeder
{

    use ResolvesCarrierCities, CarrierCitySeederTrait;
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = __DIR__ . '/smsa_cold_cities.csv';
        $this->seedCarrierCities('smsa', $csvPath, 'smsa_dom_cold_stddlv_stdwt');
    }
}
