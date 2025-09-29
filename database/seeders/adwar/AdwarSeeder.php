<?php

declare(strict_types=1);

namespace Database\Seeders\Adwar;

use App\Models\Carrier;
use App\Models\City;
use Hyperf\Database\Seeders\Seeder;
use Hypervel\Support\Facades\DB;

class AdwarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $carrier = Carrier::where('carrier', 'adwar_dry')->orWhere('carrier', 'adwar')->first();

        $carrier->update([
            'carrier' => 'adwar',
            'user_label_en' => 'Adwar',
            'user_label_ar' => 'أدوار',
            'pickup_location_available' => true,
            'cold' => true,
            'active' => true,
            'logo' => 'adwar.png',
            'request_urls' => [
                'default' => 'https://app.sky-sa.net/bolesa/adwardry/generate',
                'cold' => 'https://app.sky-sa.net/bolesa/adwarcold/generate',
            ],
            'weight' => 15,
            'price_per_kg' => 2

        ]);

        $this->addCityToCarrierr($carrier);
        $this->addAdwarToUserCarriers();
        // $this->addCarrierToPricingPlans($carrier);
    }

    private function addCityToCarrierr($carrier)
    {
        $cities = [['city_name_ar' => 'الخبر', 'city_name_en' => 'khobar'], ['city_name_ar' => 'الدمام', 'city_name_en' => 'Dammam'], ['city_name_ar' => 'الرياض', 'city_name_en' => 'Riyadh'], ['city_name_ar' => 'الظهران', 'city_name_en' => 'Dhahran']];
        foreach ($cities as  $value) {
            $city = City::where('name_ar', $value['city_name_ar'])->orWhere('name_en', $value['city_name_en'])->first();
            if ($city) {
                DB::table('carrier_city')->updateOrInsert(
                    [
                        'carrier_id' => $carrier->id,
                        'city_id' => $city->id,
                        'city_name_ar' => $city->name_ar,
                        'city_name_en' => $city->name_en,
                    ],
                    [
                        'carrier_id' => $carrier->id,
                        'city_id' => $city->id,
                        'city_name_ar' => $city->name_ar,
                        'city_name_en' => $city->name_en,
                        'applicable_for_pickup' => 1,
                        'is_consignee' => 1,
                        'is_shipper' => 1,
                    ]
                );
            }
        }
    }

    private function addAdwarToUserCarriers()
    {
        DB::table('users')
            ->update([
                'assigned_carriers' => DB::raw("CONCAT(
                     REPLACE(assigned_carriers, 'adwar_dry', 'adwar'),
                     CASE WHEN assigned_carriers NOT LIKE '%adwar%' THEN ',adwar' ELSE '' END
                 )")
            ]);
    }

    // private function addCarrierToPricingPlans(Carrier $carrier)
    // {
    //     $plans = Plan::all();
    //     foreach ($plans as  $plan) {
    //         $plan->pricing()->updateOrCreate([
    //             'cc_discount_ratio' => 62,
    //             'cod_discount_ratio' => 18,
    //             'carrier_id' => $carrier->id,
    //             'plan_id' => $plan->id
    //         ], [
    //             'cc_discount_ratio' => 62,
    //             'cod_discount_ratio' => 18,
    //             'carrier_id' => $carrier->id,
    //             'plan_id' => $plan->id
    //         ]);
    //     }
    // }
}
