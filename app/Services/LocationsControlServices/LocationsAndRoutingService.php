<?php

declare(strict_types=1);

namespace App\Services\LocationsControlServices;

use App\Models\CarrierCity;
use App\Models\CarrierService;
use App\Models\City;
use App\Models\Country;
use App\Models\ServicableArea;
use App\Services\CityResolver;
use Hypervel\Http\Request;
use Hypervel\Support\Facades\Config;
use Hypervel\Support\Facades\Http;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;

use function Hyperf\Coroutine\parallel;

class LocationsAndRoutingService
{
    public static function extractCoordinatesFromUrl(string $url): ?array
    {

        // Check if URL contains decimal format (latitude, longitude)
        $urlParts = parse_url($url);
        // If the URL contains a query string
        if (isset($urlParts['query'])) {
            parse_str($urlParts['query'], $queryParams);

            // Check if 'q' parameter is present
            if (isset($queryParams['q'])) {
                // Get the 'q' parameter, which contains latitude and longitude
                $coords = $queryParams['q'];

                // Split the coordinates by the comma
                $coordinates = explode(',', $coords);

                // Return latitude and longitude
                if (count($coordinates) == 2) {
                    return [
                        'latitude' => (float) $coordinates[0],
                        'longitude' => (float) $coordinates[1],
                    ];
                }
            }
        }

        //Shortened URL
        if (Str::contains($url, 'app.goo.gl')) {
            $location = get_headers($url, true)['Location'] ?? null;
            if (!empty($location)) {
                $pattern = '/maps\/search\/([^?]+)/';
                if (preg_match($pattern, $location, $matches)) {
                    $coordinates = str_replace(["maps/search/", "?", '+', '-'], '', $matches[1] ?? $matches[0]);
                    $coordinates = explode(',', $coordinates);
                    // Extracted latitude and longitude
                    return [
                        'latitude' => (float) $coordinates[0],
                        'longitude' => (float) $coordinates[1],
                    ];
                }
                if (
                    preg_match('/@([\-0-9\.]+),([\-0-9\.]+)/', $location, $pmatches) &&
                    Str::contains($location, ['@', 'maps/place']) &&
                    count($pmatches) > 2
                ) {
                    return [
                        'latitude' => (float) $pmatches[1],
                        'longitude' => (float) $pmatches[2],
                    ];
                }
            }
        }

        // Check if coordinates were found
        if (
            preg_match('/@([\-0-9\.]+),([\-0-9\.]+)/', $url, $matches) &&
            Str::contains($url, ['@', 'maps/place']) &&
            count($matches) > 2
        ) {
            return [
                'latitude' => (float) $matches[1],
                'longitude' => (float) $matches[2],
            ];
        }

        return null;  // Return null if no coordinates are found
    }

    public static function getUrlAddressDetails(string $url, mixed $desiredCountry = null): array
    {
        try {
            // Extract coordinates from the URL
            $desiredCountry = Country::resolveInstance($desiredCountry);
            $coordinates = self::extractCoordinatesFromUrl($url);

            if ($coordinates) {
                $details = new Location($coordinates['latitude'], $coordinates['longitude']);
                $locCountry = Country::resolveInstance($details->country);

                if ($locCountry?->id !== $desiredCountry?->id) {
                    return ['success' => false, 'message' => 'لقد قمت بتحديد موقع في بلد أخرى .. الموقع غير صحيح'];
                }
                $addressObj = (object) [
                    'latitude' => $coordinates['latitude'],
                    'longitude' => $coordinates['longitude'],
                    'address_line_1' => $details->address,
                    'display_name' => $details->address,
                    'country' => $details->country,
                    'country_id' => Country::resolveInstance($details->country)->id ?? null,
                    'city' => $details->city_name,
                    'city_id' => $details->city_id,
                    'sa_short_address' => null,
                    'label' => $details->city_name,
                    'additional_info' => ['url' => $url],
                    'supported_services' => City::resolveInstance($details->city_id)?->getAllSupportedService(true),
                    'supported_cities' => $details->supported_cities ?? []
                ];
                return ['success' => true, 'data' => $addressObj];
            } else {
                return ['success' => false, 'message' => 'لم نستطيع الوصول لهذا العنوان ، برجاء فتح الرابط على خرائط جوجل وانتظار اكتمال التحميل ثم نسخ الرابط من المتصفح'];
            }
        } catch (\Throwable $th) {
            return ['success' => false, 'message' => $th->getMessage()];
        }
    }
    public static function getShortAddressDetails(string $shortAddress): array
    {
        try {
            $shortAddress = strtoupper($shortAddress);
            $mapKey = config('odd.gmaps_apikey');
            $arr = ["input" => $shortAddress, "key" =>  $mapKey];
            $suggestions = Http::acceptJson()->get('https://maps.googleapis.com/maps/api/place/autocomplete/json?', $arr);

            if ($suggestions->ok() && !empty($suggestions->json("predictions"))) {
                $first = $suggestions->json("predictions")[0] ?? 0;
                $detail_params = ["place_id" => $first["place_id"],  "key" =>  $mapKey];
                $details = Http::acceptJson()->get('https://maps.googleapis.com/maps/api/place/details/json', $detail_params);

                if ($details->ok() && !empty($details->json("result"))) {
                    $details = $details->object()?->result;
                    $components = collect($details->address_components)->map(function ($item) {
                        return (object) [
                            'long_name' => $item->long_name,
                            'short_name' => $item->short_name,
                            'type' => $item->types[0]
                        ];
                    });
                    $city = (clone $components)->where('type', 'locality')?->first()?->long_name
                        ?? (clone $components)->where('type', 'sublocality')->orWhere('type', 'sublocality_level_1')?->first()?->long_name;

                    $citFromCoordinates = self::getLocationDetails($details->geometry->location->lat, $details->geometry->location->lng);
                    $city_id = (!empty($city)) ? CityResolver::detectCitiesFromString(city_names: $city, keys: ['id'])?->id : ($citFromCoordinates['success'] ? $citFromCoordinates['city_id'] : null);
                    $country = (clone $components)->where('type', 'country')?->first()?->short_name;
                    $addressObj = (object) [
                        'latitude' => $details->geometry->location->lat,
                        'longitude' => $details->geometry->location->lng,
                        'address_line_1' => $details->formatted_address,
                        'display_name' => $details->formatted_address,
                        'country' => $country,
                        'country_id' => Country::resolveInstance($country)?->id,
                        'city' => $city,
                        'city_id' => $city_id,
                        'sa_short_address' => $shortAddress,
                        'label' => $shortAddress,
                        'additional_info' => [
                            'url' => $details?->url,
                            'place_id' => $details?->place_id,
                            'types' => $details?->types,
                            'components' => $components->all(),
                        ],
                        'supported_services' => City::resolveInstance($city_id)?->getAllSupportedService(true),
                        'supported_cities' => ($citFromCoordinates['success'] ? $citFromCoordinates['supported_cities'] : []),
                    ];
                    return ['success' => true, 'data' => $addressObj];
                }
            }
            return ['success' => false, 'message' => 'لم نتمكن من العثور على هذا العنوان'];
        } catch (\Throwable $th) {
            return ['success' => false, 'message' => $th->getMessage()];
        }
    }

    /**
     * @param $shipper_lat
     * @param $shipper_lng
     * @param $consignee_lat
     * @param $consignee_lng
     * @return array
     */
    public static function computeRouteDistance($shipper_lat, $shipper_lng, $consignee_lat, $consignee_lng): array
    {
        $arr = [
            "origin" => [
                "location" => [
                    "latLng" => [
                        "latitude" => $shipper_lat,
                        "longitude" =>  $shipper_lng
                    ]
                ]
            ],
            "destination" => [
                "location" => [
                    "latLng" => [
                        "latitude" => $consignee_lat,
                        "longitude" =>  $consignee_lng
                    ]
                ]
            ],
            "travelMode" => "DRIVE",
            "routingPreference" => "TRAFFIC_AWARE",
            "departureTime" => now()->addMinutes(60),
            "computeAlternativeRoutes" => false,
            "routeModifiers" => [
                "avoidTolls" => false,
                "avoidHighways" => false,
                "avoidFerries" => false
            ],
            "languageCode" => "en-US",

        ];
        $routeData = Http::acceptJson()->withHeaders([
            'Content-Type' => 'application/json',
            'X-Goog-Api-Key' => Config::get('core_settings.odd.routing_matrix_apikey'),
            'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline',
        ])->post('https://routes.googleapis.com/directions/v2:computeRoutes', $arr);

        $routeLoaded = $routeData->json('routes', false);
        if (!$routeData->ok() || $routeLoaded == false) {
            return ['success' => false] + ($routeData->json('error') ?? []);
        }

        $maxDistanceAllowed = Config::get('core_settings.odd.max_distance') + Config::get('core_settings.odd.permitted_distance_margin');
        $routes = collect($routeLoaded);
        $max = $routes->max('distanceMeters');
        $duration = ceil(intval($routes->max('duration')) / 60);

        if ($routes->max('distanceMeters') <= ($maxDistanceAllowed * 1000)) {
            return [
                'accepted' => true,
                'distance' => round($max / 1000, 2),
                'duration' => $duration
            ];
        }

        return ($routes->min('distanceMeters') <= ($maxDistanceAllowed * 1000))
            ? ['success' => true, 'accepted' => true, 'distance' => round($routes->min('distanceMeters') / 1000, 2), 'duration' => $duration]
            : ['success' => false, 'accepted' => false, 'distance' => round($routes->min('distanceMeters') / 1000, 2), 'duration' => null, 'message' => "عنوان استلام الشحنة يبعد أكثر من {$maxDistanceAllowed} كم ، لذلك فهو غير مؤهل للشحن السريع"];
    }

    public static function getLocationCityIdFromDisplayName(?string $displayName = null, $with_supported_cities = false): array|int|null
    {
        if (empty($displayName)) return null;
        $options = collect(explode(',', $displayName));

        $all_supported = $options->map(fn($value) => CityResolver::detectCitiesFromString(city_names: $value, asCollection: true, keys: ['id']))->flatMap(fn($collection) => $collection);

        $firstId = $all_supported->first()?->id;
        $parentId = $all_supported->last()?->id;
        foreach ($all_supported as $value) {
            $value->update(['parent_city_id' => $parentId]);
            CarrierCity::where('city_id', $value?->id)->update(['parent_city_id' => $parentId]);
        }
        return $with_supported_cities ? ['all_supported' => $all_supported->pluck('id')->toArray(), 'first_supported' => $firstId] : $firstId;
    }

    public static function getLocationCity(Request $request): array
    {
        if ($request->country_code != 'sa') {
            return ['success' => false, 'message' => 'برجاء اختيار منطقة داخل المملكة العربية السعودية'];
        }

        $cityId = self::getLocationCityIdFromDisplayName($request->display_name);

        $cityId = $cityId ?? self::getServicableArea($request->lat, $request->lng)?->fall_back_city_id;

        if (!$cityId) {
            return ['success' => false, 'message' => 'لا يمكننا دعم هذه المدينة، برجاء الاختيار من المدن المتاحة بالأسفل'];
        }

        return ['success' => true, 'city_id' => $cityId, 'latitude' => $request->lat, 'longitude' => $request->lng];
    }

    public static function getLocationDetails($lat, $long, $restrict_country = true): array
    {
        $url = "https://nominatim.openstreetmap.org/reverse";
        $languages = ['ar', 'en'];

        $responses = parallel(array_map(
            fn($l) => fn() => Http::acceptJson()
                ->withHeaders(['User-Agent' => 'BOLESA/1.0.0', 'Accept-Language' => $l])
                ->get($url, ['format' => 'json', 'lat' => $lat, 'lon' => $long]),
            $languages
        ));

        if (!$responses[0]->ok() && !$responses[1]->ok()) return ['success' => false];

        $ar_res = $responses[0]->json();
        $server_country = strtoupper(Config::get('core_settings.bolesa.served_country'));
        $loc_county_code = strtoupper(firstKeyValue($ar_res, ['country_code', 'address.country_code'], ''));

        if ($restrict_country && $server_country != $loc_county_code) {
            throw new \Exception('برجاء اختيار منطقة داخل المملكة العربية السعودية');
        }

        $en_res = $responses[1]->json();
        $cityId = self::getCityFromLocationDetails($ar_res, $lat, $long) ?? self::getCityFromLocationDetails($en_res, $lat, $long);

        if ($cityId) {
            $supported = self::getLocationCityIdFromDisplayName($ar_res['display_name'] ?? null, true);
            $supported = $supported['all_supported'] ?? [$cityId];
            $city = City::find($cityId);
            return [
                'success' => true,
                'city' => $city->name_en,
                'city_id' => $cityId,
                'country' => Country::resolveInstance($loc_county_code)?->iso_2,
                'display_name' => firstKeyValue($ar_res, ['display_name', 'address.suburb'], $city->name_ar),
                'supported_cities' => $supported ?? [$cityId]
            ];
        }
        return [
            'success' => false,
            'country' => Country::resolveInstance($loc_county_code)?->iso_2,
            'display_name' => firstKeyValue($ar_res, ['display_name', 'address.suburb', 'address.city']),
        ];
    }

    public static function getCityFromLocationDetails(array $data, float $lat, float $long): int|null
    {
        $cityId = self::getLocationCityIdFromDisplayName($data['display_name']);
        return $cityId ?? self::getServicableArea($lat, $long)?->fall_back_city_id;
    }

    public static function getServicableArea($lat, $lng): ServicableArea|null
    {
        $activeOddIds = CarrierService::query()->odd()->pluck('id');

        if ($activeOddIds->isEmpty()) {
            return null;
        }

        $activeOdd = $activeOddIds->join(',');
        $allAreas = ServicableArea::query()
            ->where('active', true)
            ->whereRaw("carrier_service_id IN({$activeOdd})")->get();

        $area = $allAreas->filter(function ($v) use ($lat, $lng) {
            return $v->isPointInArea([$lat, $lng]);
        })->first();
        return (!empty($area)) ? $area : null;
    }
}
