<?php

declare(strict_types=1);

use App\Models\Carrier;
use Hyperf\Database\Seeders\Seeder;

class CarrierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $carriers = [
            [
                'id' => 1,
                'carrier' => 'aramex',
                'logo' => 'aramex.png',
                'user_label_en' => 'Aramex',
                'user_label_ar' => 'أرامكس',
                'active' => true,
                'notes' => null,
                'aliases' => ['aramex', 'aramex_cold', 'aramex_salla'],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'carrier' => 'smsa',
                'logo' => 'smsa.png',
                'user_label_en' => 'SMSA',
                'user_label_ar' => 'سمسا',
                'active' => true,
                'notes' => null,
                'aliases' => ['smsa', 'smsa_cold', 'smsa_pallet', 'smsa_salla', 'smsa_r2r'],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 3,
                'carrier' => 'jt_express',
                'logo' => 'JT_Express.png',
                'user_label_en' => 'J&T Express',
                'user_label_ar' => 'J&T Express',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 4,
                'carrier' => 'adwar',
                'logo' => 'adwar.png',
                'user_label_en' => 'Adwar Dry',
                'user_label_ar' => 'أدوار - شحن اعتيادي',
                'active' => false,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 5,
                'carrier' => 'kwickbox',
                'logo' => 'kwickbox.png',
                'user_label_en' => 'Kwickbox',
                'user_label_ar' => 'كويكبوكس',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 6,
                'carrier' => 'tabex',
                'logo' => 'tabex.png',
                'user_label_en' => 'Tabex',
                'user_label_ar' => 'تابكس',
                'active' => false,
                'notes' => 'الشحن من مدينتي الرياض وجدة متوفر من نفس المدينة فقط',
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 7,
                'carrier' => 'third_mile',
                'logo' => 'third_mile.png',
                'user_label_en' => '3rd Mile',
                'user_label_ar' => 'ثيرد مايل',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 8,
                'carrier' => 'aymakan',
                'logo' => 'aymakan.png',
                'user_label_en' => 'AyMakan',
                'user_label_ar' => 'أى مكان',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 9,
                'carrier' => 'barq',
                'logo' => 'barq.png',
                'user_label_en' => 'Barq',
                'user_label_ar' => 'برق',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 10,
                'carrier' => 'spl',
                'logo' => 'spl.png',
                'user_label_en' => 'SPL',
                'user_label_ar' => 'سبل',
                'active' => false,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 11,
                'carrier' => 'fastlo',
                'logo' => 'fastlo.png',
                'user_label_en' => 'Fastlo',
                'user_label_ar' => 'فاستلو',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 12,
                'carrier' => 'imile',
                'logo' => 'imile.png',
                'user_label_en' => 'IMile',
                'user_label_ar' => 'اي مايل',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 13,
                'carrier' => 'flow_express',
                'logo' => 'flow_express.png',
                'user_label_en' => 'Flow Express',
                'user_label_ar' => 'فلو اكسبرس',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 14,
                'carrier' => 'prolo',
                'logo' => 'prolo.png',
                'user_label_en' => 'prolo',
                'user_label_ar' => 'برولو',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => '2025-05-06 17:11:07',
                'updated_at' => now()
            ],
            [
                'id' => 15,
                'carrier' => 'spl',
                'logo' => 'spl.png',
                'user_label_en' => 'SPL',
                'user_label_ar' => 'سبل',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => '2025-09-03 15:35:03',
                'updated_at' => now()
            ],
            [
                'id' => 16,
                'carrier' => 'artz',
                'logo' => 'artz.png',
                'user_label_en' => 'Artz',
                'user_label_ar' => 'أرتز',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => '2025-09-03 15:35:03',
                'updated_at' => now()
            ],
            [
                'id' => 17,
                'carrier' => 'redbox',
                'logo' => 'redbox.png',
                'user_label_en' => 'Redbox',
                'user_label_ar' => 'ردبوكس',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => '2025-09-03 15:35:03',
                'updated_at' => now()
            ],
            [
                'id' => 18,
                'carrier' => 'naqel',
                'logo' => 'naqel.png',
                'user_label_en' => 'Naqel',
                'user_label_ar' => 'ناقل',
                'active' => true,
                'notes' => null,
                'aliases' => [],
                'created_at' => '2025-09-03 15:35:03',
                'updated_at' => now()
            ]
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(
                [
                    'carrier' => $carrier['carrier']
                ],
                $carrier
            );
        }
    }
}
