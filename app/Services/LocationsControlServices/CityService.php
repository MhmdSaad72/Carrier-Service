<?php

declare(strict_types=1);

namespace App\Services\LocationsControlServices;

use App\Http\Requests\QryCitiesValidationRequest;
use App\Http\Resolvers\CityQryRequestResolver;
use App\Models\City;
use App\Models\Country;
use App\Services\CityResolver;
use App\Traits\HttpResponse;
use Hyperf\Collection\Collection;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Str;

class CityService
{
    use HttpResponse;


    /**
     * You Can use This endpoint with GET Or POST Methods as parameters complixity needs
     * Key "category_division_ordering" can be send in various formats ( as sent in update shipment request OR as below)
     * @context  integer "carrier_service_id"
     * @context  Null|true "pickable" defaults to null,
     * @context  array "category_division_ordering" Will be ignored if carrier_service_id is sent,
     *    @example: {"category_division_ordering":{"temp":6,"time":[3,5]}}
     * @context  int|null "country_id":1 Will be Set by default to local country unless international shipping service selected,
     * @context  int|string "country_code":"SA", Will be ignored if country_id has been sent,
     * @context  null|string "name":"مكة",
     *
     * If international service detected & No country specified all cities from all countries will be returned groubed by country
     *  default value will be true if international detected & false if not
     * @context  boolean "group_by_country":false,
     *
     * Pagination Control may be in Body or in QueryString
     * @context "paginate":true,
     * @context "page":3,
     * @context "perPage":500
     */

    // public static function queryCitiesList(QryCitiesValidationRequest $request): array
    // {
    //     // try {
    //     $appliedServicesIds = $request->services_ids;
    //     $namesIds = isset($request->name) ? CityResolver::detectCitiesFromString(city_name: $request->name, asCollection: true, keys: ['id']) : null;

    //     if (!empty($request->name) && empty($namesIds)) {
    //         return ['success' => false, 'cities' => [], '', 'message' => 'لا يوجد نتائج للبحث'];
    //     }
    //     $idsQry = DB::table('carrier_city')->select('city_id')->distinct()
    //         ->when(isset($request->country_id), fn($q) => $q->where('carrier_city.country_id', $request->country_id))
    //         ->when(isset($request->exclude_country_id), fn($q) => $q->where('carrier_city.country_id', '!=', $request->exclude_country_id))
    //         ->when(isset($request->is_shipper), fn($q) => $q->where('is_shipper', 't'))
    //         ->when(isset($request->is_consignee), fn($q) => $q->where('is_consignee', 't'))
    //         ->when(isset($request->pickable), fn($q) => $q->where('applicable_for_pickup', 't'))
    //         ->when(isset($appliedServicesIds) && count($appliedServicesIds) > 0, fn($q) => $q->whereIn('carrier_service_id', $appliedServicesIds));

    //     $select = (($request->only_ids ?? false) and $request->country_id == localCountry()?->id)
    //         ? ['cities.id']
    //         : ['cities.id', 'name_ar', 'name_en', 'country_id', 'iso_2'];

    //     $cities = City::query()->select($select)->distinct()->whereRaw('cities.id IN (' . $idsQry->toRawSql() . ')')
    //         ->when(isset($request->name, $namesIds), fn($q) => $q->whereIn('cities.id', $namesIds))
    //         ->leftJoin('countries', 'country_id', 'countries.id')
    //         ->when((($request->only_ids ?? false) and $request->country_id == localCountry()?->id),
    //             fn($q) => $q->orderBy('cities.id')
    //         )
    //         ->when(
    //             isset($request->group_by_country) && $request->group_by_country,
    //             fn($q) => $q->groupBy(['iso_2', 'cities.id'])->orderBy('iso_2')->orderBy('name_ar'),
    //             fn($q) => $q->orderBy('cities.id'),
    //         );

    //     $paginated = $request?->paginate ?? (isset($request->perPage) || isset($request->page));
    //     $cities = !$paginated ? $cities->get()
    //         : $cities->paginate(perPage: $request->perPage ?? 100, page: $request->page ?? 1);

    //     if ($paginated) {
    //         unset($cities['first_page_url'], $cities['next_page_url'], $cities['prev_page_url'], $cities['path'], $cities['links'], $cities['last_page_url']);
    //         $pagination_data = ['pagination' => [
    //             'from' => $cities->firstItem(),
    //             'to' => $cities->lastItem(),
    //             'total' => $cities->total(),
    //             'last_page' => $cities->lastPage(),
    //             'per_page' => $cities->perPage(),
    //         ]];
    //     }
    //     if ($request->only_ids ?? false) {
    //         $cities =  $paginated ? $cities->getCollection()->pluck('id')->toArray() : $cities->pluck('id')->toArray();
    //     } else {
    //         $cities =  $paginated ? $cities->items() : $cities;
    //     }
    //     return ['success' => true, 'cities' => $cities] + ($pagination_data ?? []);
    //     // } catch (\Throwable $e) {
    //     //     return ['success' => false, 'message' => $e->getMessage(), 'cities' => []];
    //     // }
    // }

    // public static function resolveQryParams(\stdClass $request): \stdClass
    // {
    //     $qry_resolver = new CityQryRequestResolver($request);
    //     return (object) $qry_resolver->resolve();
    // }

    // public static function detectCitiesIdsByName(string $city, bool $returnIds = true, mixed $country = null): array|Collection
    // {
    //     $select = $returnIds ? ['id'] : ['*'];
    //     $country =  $country ?? localCountry();
    //     $country =  Country::resolveInstance($country);

    //     $cityVal = City::query()->whereJsonContains('search_values', $city)->where('country_id', $country->id)->get($select);
    //     if ($cityVal->count() > 0) {
    //         return $returnIds ? $cityVal->pluck('id')->toArray() : $cityVal;
    //     }

    //     $citySearch = str_replace(["'"], ["''"], $city);

    //     $cityVal = City::where('search_values', 'ILIKE', "%{$citySearch}%")->where('country_id', $country->id)->get($select);
    //     if ($cityVal->count() > 0) {
    //         return $returnIds ? $cityVal->pluck('id')->toArray() : $cityVal;
    //     }
    //     if (Str::startsWith($citySearch, ['al ', 'al', 'Al ', 'Al', 'ال'])) {
    //         $citySearchWithoutAl = str_ireplace(['al ', 'al', 'ال'], '', $citySearch);
    //         $cityVal = City::where('search_values', 'ILIKE', "%{$citySearchWithoutAl}%")->get($select);
    //         if ($cityVal->count() > 0) {
    //             return $returnIds ? $cityVal->pluck('id')->toArray() : $cityVal;
    //         }
    //     }
    //     $citySearchClean = str_ireplace(['أ', 'إ'], 'ا', $citySearch);
    //     $cityVal =  City::where('search_values', 'ILIKE', "%{$citySearchClean}%")->where('country_id', $country->id)->get($select);
    //     return $returnIds ? $cityVal->pluck('id')->toArray() : $cityVal;
    // }

    /** Get local City id from Integrated cit object  */
    // public static function detectLocalCityIdFromString(string $city, mixed $country = null): int|null
    // {
    //     $country =  $country ?? localCountry();
    //     $country =  Country::resolveInstance($country);
    //     $cityVal = City::whereJsonContains('search_values', $city)->where('country_id', $country->id)?->first()?->id;
    //     if (!empty($cityVal)) return $cityVal;
    //     $citySearch = str_replace(["'"], ["''"], $city);
    //     $cityVal = City::where('search_values', 'ILIKE', "%{$citySearch}%")->where('country_id', $country->id)?->first()?->id;
    //     if (!empty($cityVal)) return $cityVal;

    //     if (Str::startsWith($citySearch, ['al ', 'al', 'Al ', 'Al', 'ال', 'حي ', 'حى '])) {
    //         $citySearchWithoutAl = str_ireplace(['al ', 'al', 'ال'], '', $citySearch);
    //         $cityVal = City::where(
    //             fn($q) => $q->whereJsonContains('search_values', $citySearchWithoutAl)->orWhere('search_values', 'ILIKE', "%{$citySearchWithoutAl}%")
    //         )->where('country_id', $country->id)?->first()?->id;
    //         if (!empty($cityVal)) return $cityVal;
    //     }
    //     $desc_words = ['province', 'district', 'governorate', 'محافظة', 'مقاطعة'];
    //     if (Str::contains($citySearch, $desc_words, true)) {
    //         $citySearch = trim(str_ireplace($desc_words, '', $citySearch));
    //         $cityVal = City::where(
    //             fn($q) => $q->whereJsonContains('search_values', $citySearch)->orWhere('search_values', 'ILIKE', "%{$citySearch}%")
    //         )->where('country_id', $country->id)?->first()?->id;
    //         if (!empty($cityVal)) return $cityVal;
    //     }
    //     $citySearchClean = str_ireplace(['أ', 'إ'], 'ا', $citySearchWithoutAl ?? $citySearch);
    //     return City::where(
    //         fn($q) => $q->whereJsonContains('search_values', $citySearchClean)->orWhere('search_values', 'ILIKE', "%{$citySearchClean}%")
    //     )->where('country_id', $country->id)?->first()?->id;
    // }


    /**
     * Get all Local cities in Saudi Arabia
     */
    // public static function getLocalCities($forShipper = true, $notOriginal = true, $dry = true, bool $integration_av = false)
    // {
    //     $data['paginate'] = false;
    //     $data['country_id'] = localCountry()?->id;
    //     if ($forShipper) $data['is_shipper'] = true;
    //     if ($notOriginal) {
    //         $assigned_carriers = auth()->user()->carriers->transform(function ($carrier) use ($dry) {
    //             $defService = $carrier->getDefaultService();
    //             $evaluate = (!$dry && $defService->cold) || ($dry && $defService->dry);
    //             $carrier->defService =  ($evaluate) ? $defService : null;
    //             return $carrier;
    //         });
    //         if ($integration_av) {
    //             $assigned_carriers = $assigned_carriers->filter(
    //                 fn($c) =>
    //                 !empty($c->defService) && $c->defService->availablity_options->stores_integrations_available == true
    //             );
    //         }
    //         $data['carrier_ids'] = $assigned_carriers->pluck('carrier')->toArray();
    //         $data['is_consignee'] = true;
    //         if (!$dry) $data["category_division_ordering"] = ["temp" => 7];
    //     }

    //     return self::queryCitiesList($data);
    // }


    // public static function getCarrierShipperCities(Carrier $carrier): array
    // {
    //     $citiesRelIds = $carrier->getDefaultService()?->service_ids_for_cities_rel;

    //     return DB::table('carrier_city')->where('country_id', localCountry()?->id)
    //         ->whereIn('carrier_service_id', $citiesRelIds)
    //         ->where('is_shipper', 't')->get()->toArray();
    // }

    // public static function getCarrierConsigneeCities(Carrier $carrier, bool $localOnly = true): array
    // {
    //     $citiesRelIds = $carrier->getDefaultService()?->service_ids_for_cities_rel;
    //     return DB::table('carrier_city')
    //         ->when($localOnly, fn($q) => $q->where('country_id', localCountry()?->id))
    //         ->whereIn('carrier_service_id', $citiesRelIds)
    //         ->where('is_consignee', 't')->get()->toArray();
    // }
    // public static function getServiceShipperCities(mixed $service): array
    // {
    //     $service = CarrierService::resolveInstance($service);
    //     if (!empty($service) && !empty($service?->carrier_id)) {

    //         return DB::table('carrier_city')
    //             ->select('city_name_ar', 'city_name_en', 'country_id')
    //             ->where('country_id', '=', localCountry()?->id)
    //             ->when(
    //                 !empty($service?->service_ids_for_cities_rel),
    //                 fn($q) => $q->whereIn('carrier_service_id', $service?->service_ids_for_cities_rel)
    //             )
    //             ->when(
    //                 !empty($service?->carrier_id),
    //                 fn($q) => $q->where('carrier_id', $service?->carrier_id)
    //             )
    //             ->where('is_shipper', 't')->get()->toArray();
    //     }
    //     return [];
    // }

    // public static function getServiceConsigneeCities(mixed $service): array
    // {
    //     $service = CarrierService::resolveInstance($service);
    //     if (!empty($service) && !empty($service?->carrier_id)) {

    //         return DB::table('carrier_city')
    //             ->select('city_name_ar', 'city_name_en', 'country_id')
    //             ->when(
    //                 $service->is_international,
    //                 fn($q) => $q->where('country_id', '!=', localCountry()?->id)->orderBy('country_id'),
    //                 fn($q) => $q->where('country_id', '=', localCountry()?->id)
    //             )
    //             ->when(
    //                 !empty($service?->service_ids_for_cities_rel),
    //                 fn($q) => $q->whereIn('carrier_service_id', $service?->service_ids_for_cities_rel)
    //             )
    //             ->when(
    //                 !empty($service?->carrier_id),
    //                 fn($q) => $q->where('carrier_id', $service?->carrier_id)
    //             )
    //             ->where('is_consignee', 't')->get()->toArray();
    //     }
    //     return [];
    // }

    // public static function getCityApplicableServices(int $cityId, bool $dry = true, $for_type = 'is_shipper', $is_return = false)
    // {
    //     $ids = City::resolveInstance($cityId)?->getAllSupportedService(true);
    //     return CarrierService::whereIn('id', $ids)
    //         ->when($dry, fn($q) => $q->dry())
    //         ->when($is_return, fn($q) => $q->where('is_return_available', true))
    //         ->where('is_return_service', $is_return)
    //         ->get();
    // }


    // public static function getCarrierCities(int|string|Carrier $carrier, null|int|string|CarrierService $service = null, null|int|string|Country $country = null): array
    // {
    //     $carrier = Carrier::resolveInstance($carrier);
    //     $service = (isset($service)) ? CarrierService::resolveInstance($service) : $carrier->getDefaultService();
    //     if (empty($carrier) && empty($service)) throw new \Exception("Carrier & shipping service cannot be identified", 422);
    //     $country_id = ($service->is_international && isset($country)) ? Country::resolveInstance($country)?->id : null;
    //     $selectArr = ['city_id', 'city_name_en', 'city_name_ar', 'applicable_for_pickup', 'is_shipper', 'is_consignee', 'countries.iso_2'];

    //     return DB::table('carrier_city')->select($selectArr)
    //         ->when(!$service->is_international, fn($q) => $q->where('country_id', localCountry()?->id)->orderBy('country_id'))
    //         ->when($service->is_international && $country_id, fn($q) => $q->where('country_id', $country_id))
    //         ->whereIn('carrier_service_id', $service->service_ids_for_cities_rel)
    //         ->leftJoin('countries', 'countries.id', '=', 'carrier_city.country_id')
    //         ->orderBy('city_id')->get()->map(fn($city) => [
    //             'id' => $city->city_id,
    //             'name_en' => $city->city_name_en,
    //             'name_ar' => $city->city_name_ar,
    //             'applicable_for_pickup' => $city->applicable_for_pickup,
    //             'shipping_city' => $city->is_shipper,
    //             'receiving_city' => $city->is_consignee,
    //             'country_code' => $city->iso_2,
    //         ])->toArray();
    // }

    // // public static function getPairableConsigneesForShipper(int|Address $shipperAddr, bool $onlyBuilder = true): Builder|Collection|array
    // // {
    // //     $srcCity = Address::resolveInstance($shipperAddr);
    // //     $srcCitySupportedServicesIds = array_map(fn($cs) => $cs['id'], $srcCity->city_rel->getAllSupportedService());
    // //     $idsJoined =  count($srcCitySupportedServicesIds) > 0 ? join(',', $srcCitySupportedServicesIds) : '';

    // //     if (!empty($carriersIdsJoined)) {
    // //         $subSelect = "SELECT DISTINCT city_id from carrier_city WHERE is_consignee = true AND carrier_service_id IN({$idsJoined})";
    // //         /* Find Pairable Cities */
    // //         $builder = Address::query()->where('for_type', 'consignee')
    // //             ->whereRaw("city_id IN( {$subSelect} )");
    // //         return ($onlyBuilder) ? $builder : $builder->get();
    // //     }
    // //     return [];
    // // }


    // public static function isPairableCitiesForCarrier(int|City $city, int|City $ndCity, Carrier|int|string $carrier): bool
    // {
    //     $carrier = Carrier::resolveInstance($carrier);
    //     $service = $carrier->getDefaultService();
    //     return self::isPairableCitiesForService($city, $ndCity, $service);
    // }

    // public static function isPairableCitiesForService(int|City $city, int|City $ndCity, CarrierService|int|string $service): bool
    // {
    //     $service = CarrierService::resolveInstance($service);
    //     $service_ids = $service->service_ids_for_cities_rel;
    //     $city = City::resolveInstance($city);
    //     $ndCity = City::resolveInstance($ndCity);

    //     $stAvailable = DB::table('carrier_city')
    //         ->whereIn('carrier_service_id', $service_ids)
    //         ->where('city_id', $city->id)
    //         ->where('is_shipper', 't')
    //         ->first();

    //     $ndAvailable = DB::table('carrier_city')
    //         ->whereIn('carrier_service_id', $service_ids)
    //         ->where('city_id', $city->id)
    //         ->where('is_consignee', 't')
    //         ->first();

    //     return (!empty($stAvailable) && !empty($ndAvailable));
    // }

    // public static function unifyDuplicatedCities(int|City $main_city, array $duplicated): array
    // {
    //     try {
    //         $main_city = City::resolveInstance($main_city);
    //         $duplicated = City::whereIn('id', $duplicated)->get();
    //         $duplicated_countries = (clone $duplicated)?->pluck('country_id')->toArray();
    //         $in_same_country = clean_filter_array(array_merge([$main_city->country_id], $duplicated_countries));
    //         if (count($in_same_country) > 1) {
    //             return ['success' => false, 'message' => 'Duplicated cities are not located in the same country'];
    //         }

    //         $main_city_id = $main_city?->id ?? null;
    //         $duplicated_ids = (clone $duplicated)?->pluck('id')->toArray();
    //         $search_values_s = (clone $duplicated)?->pluck('search_values')->toArray();

    //         DB::beginTransaction();
    //         DB::table('carrier_city')->whereIn('city_id', $duplicated_ids)->update(['city_id' => $main_city_id]);
    //         DB::table('addresses')->whereIn('city_id', $duplicated_ids)->update(['city_id' => $main_city_id]);
    //         DB::table('carriers_branches')->whereIn('city_id', $duplicated_ids)->update(['city_id' => $main_city_id]);
    //         DB::table('shipping_awbs')->whereIn('shipper_city_id', $duplicated_ids)->update(['shipper_city_id' => $main_city_id]);
    //         DB::table('shipping_awbs')->whereIn('consignee_city_id', $duplicated_ids)->update(['consignee_city_id' => $main_city_id]);
    //         DB::table('pending_shipping_awbs')->whereIn('shipper_city_id', $duplicated_ids)->update(['shipper_city_id' => $main_city_id]);
    //         DB::table('pending_shipping_awbs')->whereIn('consignee_city_id', $duplicated_ids)->update(['consignee_city_id' => $main_city_id]);
    //         DB::table('odd_pending_orders')->whereIn('consignee_city_id', $duplicated_ids)->update(['consignee_city_id' => $main_city_id]);

    //         $search_values = clean_filter_array(array_merge($main_city->search_values, ...$search_values_s));
    //         $main_city->search_values = $search_values;
    //         $main_city->save();
    //         DB::table('cities')->whereIn('id', $duplicated_ids)->delete();

    //         DB::commit();

    //         return [
    //             'success' => true,
    //             'message' => "The duplicated city/ies has been successfully unified to city id {$main_city_id}",
    //         ];
    //     } catch (\Throwable $th) {
    //         Log::info("Countries Exception", [$th]);

    //         DB::rollBack();
    //         return ['success' => false, 'message' => $th->getMessage()];
    //     }
    // }

    // /**-----------------------------------------------------------------------------*/
    // /**------------------Not Done Revision for new Structure----------------*/
    // /**-----------------------------------------------------------------------------*/

    // public static function getPairableCities(City|string|int $city, City|string|int|null $ndCity = null, bool $dry = true, $domestic = true)
    // {
    //     $city = City::resolveInstance($city);
    //     $ndCity = City::resolveInstance($ndCity);

    //     $services = self::fetchCarriersServices('is_shipper', $city, $dry, $domestic);
    //     $carriersIds = $services->pluck('carrier_id')->toArray();
    //     $carriersIdsJoined = implode(",", $carriersIds);

    //     $pairable =  $pairable_addresses = $pickup_available = [];

    //     try {
    //         if (empty($ndCity) && !empty($carriersIds)) {
    //             $subSelect = "SELECT DISTINCT city_id from carrier_city WHERE is_consignee = true AND carrier_id IN({$carriersIdsJoined})";
    //             /* Find Pairable Cities */
    //             $pairable = City::query()->whereRaw("id IN( {$subSelect} )")->get()->toArray();
    //             $pairable_addresses = array_filter(
    //                 AddressResource::collection(
    //                     Address::where('for_type', 'consignee')
    //                         ->whereRaw("city_id IN( {$subSelect} )")
    //                         ->orderBy('id', 'desc')
    //                         ->limit(5)
    //                         ->get()
    //                 )->each->additional(['dry' => $dry])->jsonSerialize(),
    //                 fn($addr) => !empty($addr['carriers'])
    //             );
    //         } elseif (!empty($ndCity)) {
    //             /* Filter Carriers Serving the two cities */
    //             $services = self::fetchCarriersServices('is_consignee', $city, $dry, $domestic);
    //             $cCarriersIds = $services->pluck('carrier_id')->toArray();
    //             $carriersIdsJoined = implode(",", array_intersect($carriersIds, $cCarriersIds));
    //         }
    //         $carriers = empty($carriersIdsJoined) ? collect() : Carrier::whereRaw("id IN({$carriersIdsJoined})")
    //             ->select('id', 'carrier', 'logo', 'user_label_en', 'user_label_ar', 'def_service_id')->get();
    //         /* Detect if pickup available for shipper city */
    //         $pickupCarriers = DB::table('carrier_city')
    //             ->where('city_id', $city->id)
    //             ->where('applicable_for_pickup', true)
    //             ->where('is_shipper', true)
    //             ->distinct()
    //             ->select('carrier_id')->pluck('carrier_id');

    //         $cs = Carrier::whereIn('id', $pickupCarriers)->pluck('carrier')->toArray();
    //         foreach ($cs as  $v) $pickup_available[$v] = true;
    //     } catch (\Throwable $e) {
    //         Log::error("getPairableCities Exception: ", (array) $e);
    //     }

    //     return [
    //         'carriers' => $carriers->toArray(),
    //         'pairable_cities' => $pairable,
    //         'pairable_addresses' => $pairable_addresses,
    //         'pickup_available' => $pickup_available
    //     ];
    // }

    // private static function fetchCarriersServices(string $for_type, ?City $city, bool $dry = true, bool $domestic = true)
    // {
    //     $cold = !$dry;
    //     $selectArr = [
    //         'carrier_services.id',
    //         'service_ids_for_cities_rel',
    //         'carrier_services.carrier_id',
    //         'carriers.carrier',
    //         'carrier_services.label_en',
    //         'carrier_services.label_ar',
    //         'carrier_services.logo',
    //     ];
    //     return CarrierService::query()
    //         ->select($selectArr)
    //         ->whereRaw("carrier_services.id IN(SELECT carrier_service_id from carrier_city where city_id = {$city->id} AND {$for_type} = true )")
    //         ->when($cold, fn($q) => $q->cold())
    //         ->when($dry, fn($q) => $q->dry())
    //         ->when($domestic, fn($q) => $q->dry())
    //         ->default()->domestic()
    //         ->leftJoin('carriers', 'carriers.id', '=', 'carrier_services.carrier_id')
    //         ->get();
    // }
}
