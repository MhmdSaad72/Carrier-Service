<?php

declare(strict_types=1);

use App\Traits\CarrierCitySeederTrait;
use App\Traits\ResolvesCarrierCities;
use Hyperf\Database\Seeders\Seeder;


class SMSAPalletSeeder extends Seeder
{
    use ResolvesCarrierCities, CarrierCitySeederTrait;
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = __DIR__ . '/smsa_pallet_cities.csv';
        $this->seedCarrierCities('smsa', $csvPath, 'smsa_dom_dry_stddlv_hvywt');
    }
}
