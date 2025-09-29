<?php

declare(strict_types=1);

use App\Models\Country;
use Hyperf\Database\Seeders\Seeder;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $countries = [
            [
                'id' => 1,
                'country_en' => 'Saudi Arabia',
                'country_ar' => 'المملكة العربية السعودية',
                'iso_2' => 'SA',
                'iso_3' => 'KSA',
                'phone_code' => '00966',
                'currency_code' => 'SAR',
                'currency_en' => 'RIAL(SAR)',
                'currency_ar' => 'ر.س',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'country_en' => 'Egypt',
                'country_ar' => 'مصر',
                'iso_2' => 'EG',
                'iso_3' => 'EGY',
                'phone_code' => '0020',
                'currency_code' => 'EGP',
                'currency_en' => 'EGP',
                'currency_ar' => 'ج.م',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 3,
                'country_en' => 'United Arab Emirates',
                'country_ar' => 'الإمارات العربية المتحدة',
                'iso_2' => 'AE',
                'iso_3' => 'ARE',
                'phone_code' => '00971',
                'currency_code' => 'AED',
                'currency_en' => 'DIRHAM (AED)',
                'currency_ar' => 'درهم إماراتي',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 4,
                'country_en' => 'Bahrain',
                'country_ar' => 'البحرين',
                'iso_2' => 'BH',
                'iso_3' => 'BHR',
                'phone_code' => '00973',
                'currency_code' => 'BHD',
                'currency_en' => 'DINAR (BHD)',
                'currency_ar' => 'دينار بحريني',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 5,
                'country_en' => 'KUWAIT',
                'country_ar' => 'الكويت',
                'iso_2' => 'KW',
                'iso_3' => 'KWT',
                'phone_code' => '00965',
                'currency_code' => 'KWD',
                'currency_en' => 'DINAR (KWD)',
                'currency_ar' => 'دينار كويتي',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        foreach ($countries as $country) {
            Country::updateOrCreate(
                [
                    'iso_2' => $country['iso_2']
                ],
                $country
            );
        }
    }
}
