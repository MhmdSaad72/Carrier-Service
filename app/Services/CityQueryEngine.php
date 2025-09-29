<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Requests\QryCitiesValidationRequest;
use App\Models\City;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Log;

class CityQueryEngine
{
    public static function queryCitiesList(QryCitiesValidationRequest $request): array
    {
        $appliedServicesIds = $request->input('services_ids', []);
        $names = $request->input('names', []);
        $namesIds = !empty($names) ? CityResolver::detectCitiesFromString(city_names: $names, asCollection: true, keys: ['id']) : null;
        if (!empty($names) && empty($namesIds)) {
            return ['success' => false, 'cities' => [], '', 'message' => 'لا يوجد نتائج للبحث'];
        }
        $idsQry = DB::table('carrier_city')->select('city_id')->distinct()
            ->when($request->input('country_id'), fn($q) => $q->where('carrier_city.country_id', $request->input('country_id')))
            ->when($request->input('exclude_country_id'), fn($q) => $q->where('carrier_city.country_id', '!=', $request->input('exclude_country_id')))
            ->when($request->input('is_shipper'), fn($q) => $q->where('is_shipper', 't'))
            ->when($request->input('is_consignee'), fn($q) => $q->where('is_consignee', 't'))
            ->when($request->input('pickable'), fn($q) => $q->where('applicable_for_pickup', 't'))
            ->when(!empty($appliedServicesIds), fn($q) => $q->whereIn('carrier_service_id', $appliedServicesIds));

        $select = (($request->input('only_ids') ?? false) and $request->input('country_id') == localCountry()?->id)
            ? ['cities.id']
            : ['cities.id', 'name_ar', 'name_en', 'country_id', 'iso_2'];

        $cities = City::query()->select($select)->distinct()->whereRaw('cities.id IN (' . $idsQry->toRawSql() . ')')
            ->when(isset($names, $namesIds), fn($q) => $q->whereIn('cities.id', $namesIds))
            ->leftJoin('countries', 'country_id', 'countries.id')
            ->when((($request->input('only_ids') ?? false) and $request->input('country_id') == localCountry()?->id),
                fn($q) => $q->orderBy('cities.id')
            )
            ->when(
                $request->input('group_by_country') && $request->input('group_by_country'),
                fn($q) => $q->groupBy(['iso_2', 'cities.id'])->orderBy('iso_2')->orderBy('name_ar'),
                fn($q) => $q->orderBy('cities.id'),
            );

        $paginated = $request?->paginate ?? ($request->input('perPage') || $request->input('page'));
        $cities = !$paginated ? $cities->get()
            : $cities->paginate(perPage: $request->input('perPage') ?? 100, page: $request->input('page') ?? 1);

        if ($paginated) {
            unset($cities['first_page_url'], $cities['next_page_url'], $cities['prev_page_url'], $cities['path'], $cities['links'], $cities['last_page_url']);
            $pagination_data = ['pagination' => [
                'from' => $cities->firstItem(),
                'to' => $cities->lastItem(),
                'total' => $cities->total(),
                'last_page' => $cities->lastPage(),
                'per_page' => $cities->perPage(),
            ]];
        }
        if ($request->input('only_ids') ?? false) {
            $cities =  $paginated ? $cities->getCollection()->pluck('id')->toArray() : $cities->pluck('id')->toArray();
        } else {
            $cities =  $paginated ? $cities->items() : $cities;
        }
        return ['success' => true, 'cities' => $cities] + ($pagination_data ?? []);
    }
}
