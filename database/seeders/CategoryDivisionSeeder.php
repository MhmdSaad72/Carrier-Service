<?php

declare(strict_types=1);

use App\Models\CategoryDivision;
use Hyperf\Database\Seeders\Seeder;

class CategoryDivisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $categoryDivisions = [
            [
                'id' => 1,
                'division' => 'in_out',
                'allow_multi' => false,
                'showable' => true,
                'division_handler' => 'boolean_column',
                'boolean_column_name' => 'is_international',
                'label_en' => 'Country Based Categories',
                'label_ar' => 'التصنيف حسب نطاق الشحن',
                'desc_en' => 'Domestic or international shipping',
                'desc_ar' => 'شحن محلي أو دولي',
                'icon' => json_encode([
                    'web' => 'fa-solid fa-earth-americas',
                    'mobile' => 'earth-americas-solid.svg'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 2,
                'division' => 'time',
                'allow_multi' => false,
                'showable' => true,
                'division_handler' => 'category',
                'boolean_column_name' => null,
                'label_en' => 'Time Based Categories',
                'label_ar' => 'التصنيف حسب زمن التوصيل',
                'desc_en' => 'If your store or products require that delivery time be taken into consideration, you can choose the appropriate classification for the required delivery time, for example (same day, immediate(ODD), regular)',
                'desc_ar' => 'إذا كان متجرك أو منتجاتك تتطلب مراعاة زمن التوصيل بشكل أساسي يمكنك اختيار التصنيف المناسب لزمن التوصيل المطلوب مثال (في نفس اليوم ، فوري، اعتيادي)',
                'icon' => json_encode([
                    'web' => 'fa-solid fa-stopwatch',
                    'mobile' => 'stopwatch-solid.svg'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 3,
                'division' => 'temp',
                'allow_multi' => false,
                'showable' => true,
                'division_handler' => 'category',
                'boolean_column_name' => null,
                'label_en' => 'Temperature Based Categories',
                'label_ar' => 'التصنيف حسب درجة الحرارة',
                'desc_en' => 'If your store or products require temperature then there are different temperature categories that suit your business',
                'desc_ar' => 'إذا كان متجرك أو منتجاتك تتطلب مراعاة درجة الحرارة عند الشحن ستجد هنا التصنيفات المختلفة لدرجات الحرارة التي تناسب أعمالك',
                'icon' => json_encode([
                    'web' => 'fa-regular fa-snowflake',
                    'mobile' => 'snowflake-regular.svg'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => 4,
                'division' => 'weight',
                'allow_multi' => true,
                'showable' => true,
                'division_handler' => 'category',
                'boolean_column_name' => null,
                'label_en' => 'Weight Based Categories',
                'label_ar' => 'التصنيف حسب وزن وحجم الشحنات',
                'desc_en' => 'If your shipments contain large sizes or weights that cannot be transported in traditional shipping boxes, you can choose heavy or specialized shipping services for large sizes that suit your needs.',
                'desc_ar' => 'إذا كانت شحناتك تحتوي على أحجام أو أوزان كبيرة لا يمكن نقلها في بوكسات الشحن التقليدية يمكنك اختيار خدمات الشحن الثقيل أو المخصص للأحجام الكبيرة التي تلائم احتياجاتك',
                'icon' => json_encode([
                    'web' => 'fa-solid fa-weight-scale',
                    'mobile' => 'weight-scale-solid.svg'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        foreach ($categoryDivisions as $categoryDivision) {
            CategoryDivision::updateOrCreate(
                [
                    'division' => $categoryDivision['division']
                ],
                $categoryDivision
            );
        }
    }
}
