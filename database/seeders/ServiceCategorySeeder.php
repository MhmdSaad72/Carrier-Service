<?php

declare(strict_types=1);

use App\Models\ServiceCategory;
use Hyperf\Database\Seeders\Seeder;

class ServiceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $serviceCategories = [
            [
                'id' => 1,
                'category_division_id' => 1,
                'category' => 'domestic',
                'active' => true,
                'label_en' => 'Domestic',
                'label_ar' => 'محلي',
                'desc_en' => 'Local (in same country) shipping',
                'desc_ar' => 'شحن محلي داخل المملكة',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'category_division_id' => 1,
                'category' => 'international',
                'active' => true,
                'label_en' => 'International',
                'label_ar' => 'دولي',
                'desc_en' => 'From country to country shipping',
                'desc_ar' => 'شحن من داخل المملكة إلى دولة لأخرى',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 3,
                'category_division_id' => 2,
                'category' => 'std_dlv',
                'active' => true,
                'label_en' => 'Standard',
                'label_ar' => 'اعتيادي',
                'desc_en' => 'Standard delivery takes 2 to 5 business days',
                'desc_ar' => 'التوصيل الاعتيادي يستغرق من 2 إلى 5 أيام عمل',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 4,
                'category_division_id' => 2,
                'category' => 'same_day',
                'active' => true,
                'label_en' => 'Same Day',
                'label_ar' => 'في نفس اليوم',
                'desc_en' => 'same day shipping within 12 hours',
                'desc_ar' => 'الشحن في نفس اليوم خلال 12 ساعة',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 5,
                'category_division_id' => 2,
                'category' => 'odd',
                'active' => true,
                'label_en' => 'On Demand Delivery',
                'label_ar' => 'عند الطلب',
                'desc_en' => 'On Demand Delivery takes 1 to 2 Hours',
                'desc_ar' => 'يستغرق التسليم عند الطلب من ساعة إلى ساعتين',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 6,
                'category_division_id' => 3,
                'category' => 'dry',
                'active' => true,
                'label_en' => 'Dry',
                'label_ar' => 'جاف',
                'desc_en' => 'Dry shipping for products don\'t require low temperature',
                'desc_ar' => 'الشحن الجاف للمنتجات التي لا تتطلب درجة حرارة منخفضة',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 7,
                'category_division_id' => 3,
                'category' => 'cold',
                'active' => true,
                'label_en' => 'Cold',
                'label_ar' => 'مبرد',
                'desc_en' => 'Cold shipping for products require low temperature',
                'desc_ar' => 'الشحن الجاف للمنتجات التي تتطلب درجة حرارة منخفضة',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 8,
                'category_division_id' => 4,
                'category' => 'std_weight',
                'active' => true,
                'label_en' => 'Standard Weight',
                'label_ar' => 'وزن اعتيادي',
                'desc_en' => 'Shipping products of normal weight or packable sizes in standard shipping boxes',
                'desc_ar' => 'شحن المنتجات ذات الوزن الاعتيادي أو الأحجام القابلة للتغليف في بوكسات الشحن المعيارية',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 9,
                'category_division_id' => 4,
                'category' => 'heavy',
                'active' => true,
                'label_en' => 'Heavy Weight',
                'label_ar' => 'شحنات ثقيلة',
                'desc_en' => 'Shipping products of heavy weight or unpackable sizes in standard shipping boxes',
                'desc_ar' => 'شحن المنتجات ذات الوزن الثقيل أو الأحجام غير القابلة للتعبئة في صناديق الشحن القياسية',
                'icon' => json_encode([
                    'web' => 'service_category_default.png',
                    'mobile' => 'service_category_default.png'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        foreach ($serviceCategories as $serviceCategory) {
            ServiceCategory::updateOrCreate(
                [
                    'category_division_id' => $serviceCategory['category_division_id'],
                    'category' => $serviceCategory['category']
                ],
                $serviceCategory
            );
        }
    }
}
