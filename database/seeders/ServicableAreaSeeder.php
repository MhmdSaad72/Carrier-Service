<?php

declare(strict_types=1);

use App\Models\Carrier;
use App\Models\ServicableArea;
use Hyperf\Database\Seeders\Seeder;

class ServicableAreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $carrier = Carrier::resolveInstance('barq');
        $servicableAreas = [
            [
                'id' => 1,
                'area_label' => 'Riyadh Coverage Area',
                'area_points' => json_encode([
                    [24.8642777, 46.5479137],
                    [24.7950336, 46.5510492],
                    [24.7753878, 46.5227247],
                    [24.7389067, 46.4895932],
                    [24.7302978, 46.5183091],
                    [24.7202017, 46.5409276],
                    [24.6859001, 46.5446976],
                    [24.6765432, 46.4974815],
                    [24.6492409, 46.4571504],
                    [24.5981891, 46.4558033],
                    [24.5455724, 46.4743563],
                    [24.5188614, 46.4894493],
                    [24.4939437, 46.4983652],
                    [24.4821424, 46.5397183],
                    [24.4656499, 46.578988],
                    [24.4678971, 46.6177373],
                    [24.4877524, 46.6924791],
                    [24.5192913, 46.7603879],
                    [24.5303812, 46.7851037],
                    [24.5408424, 46.8209844],
                    [24.4902491, 46.9332677],
                    [24.5195946, 46.9597085],
                    [24.5752944, 46.9050306],
                    [24.6230554, 46.8878644],
                    [24.6742299, 46.946916],
                    [24.7609291, 46.8947309],
                    [24.8100088, 46.9199117],
                    [24.8340031, 46.8963968],
                    [24.8455303, 46.9075519],
                    [24.8916254, 46.8974326],
                    [24.9677516, 46.8589719],
                    [24.9483491, 46.8109162],
                    [24.9674592, 46.7817399],
                    [25.0002609, 46.7724683],
                    [25.0110792, 46.7085885],
                    [24.9559801, 46.6186381],
                    [24.9268731, 46.5650798],
                    [24.8642777, 46.5479137]
                ]),
                // 'fall_back_city_id' => 824,
                'active' => true,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'carrier_id' => $carrier->id,
                'carrier_service_id' => $carrier->getDefaultService()?->id,
                'area_screen_shot' => 'https://app.bolesa.net/images/coverage-areas/riyadh-barq-coverage.jpg'
            ],
            [
                'id' => 2,
                'area_label' => 'Dammam Coverage Area',
                'area_points' => json_encode([
                    [26.4526634, 49.9774071],
                    [26.3954769, 49.979467],
                    [26.3911714, 50.0206657],
                    [26.3130294, 50.0412651],
                    [26.2767093, 50.0186058],
                    [26.1855511, 50.033712],
                    [26.0961715, 50.0852104],
                    [26.0517645, 50.1264091],
                    [26.0974048, 50.173101],
                    [26.1411781, 50.186834],
                    [26.1652155, 50.2204796],
                    [26.239146, 50.2300926],
                    [26.4274556, 50.2472588],
                    [26.5380827, 50.2019402],
                    [26.4913864, 50.076284],
                    [26.4526634, 49.9774071]
                ]),
                // 'fall_back_city_id' => 554,
                'active' => true,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'carrier_id' => $carrier->id,
                'carrier_service_id' => $carrier->getDefaultService()?->id,
                'area_screen_shot' => 'https://app.bolesa.net/images/coverage-areas/dammam-barq-coverage.jpg'
            ],
            [
                'id' => 3,
                'area_label' => 'Jazan Coverage Area',
                'area_points' => json_encode([
                    [21.8037679, 39.0100813],
                    [21.3938957, 39.1645765],
                    [21.394535, 39.3176985],
                    [21.4654833, 39.3307448],
                    [21.5178734, 39.3204451],
                    [21.5785457, 39.2861128],
                    [21.6398307, 39.2559004],
                    [21.6921578, 39.2538405],
                    [21.7801776, 39.2552138],
                    [21.8483876, 39.2188215],
                    [21.8037679, 39.0100813]
                ]),
                // 'fall_back_city_id' => 599,
                'active' => true,
                'deleted_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'carrier_id' => $carrier->id,
                'carrier_service_id' => $carrier->getDefaultService()?->id,
                'area_screen_shot' => 'https://app.bolesa.net/images/coverage-areas/jeddah-barq-coverage.jpg'
            ]
        ];

        foreach ($servicableAreas as $servicableArea) {
            ServicableArea::updateOrCreate(
                [
                    'id' => $servicableArea['id']
                ],
                $servicableArea
            );
        }
    }
}
