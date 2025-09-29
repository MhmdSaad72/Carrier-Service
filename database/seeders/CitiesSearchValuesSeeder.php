<?php

declare(strict_types=1);

use App\Models\City;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\Log;

class CitiesSearchValuesSeeder extends Seeder
{
    public function run(): void
    {
        City::leftJoin('carrier_city as c_city', 'cities.id', '=', 'c_city.city_id')
            ->select([
                'cities.id as id',
                'cities.search_values as search_values',
                'cities.name_ar as name_ar',
                'cities.name_en as name_en',
                'c_city.city_name_en as c_name_en',
                'c_city.city_name_ar as c_name_ar'
            ])
            ->get()
            ->each(function ($item) {
                $search_values = is_array($item->search_values) ? $item->search_values : json_decode($item->search_values, true);
                $collection = collect($item)->except('search_values', 'id')->toArray();
                $result = array_unique(array_merge($search_values ?? [], array_values($collection)));
                $item->search_values = array_values(array_filter(array_values($result)));
                $item->save(); // Save changes to the model instance
            });
    }
}
