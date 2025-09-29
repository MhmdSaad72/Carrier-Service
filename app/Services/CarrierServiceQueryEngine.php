<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Requests\FindOptimalCarrierServicesRequest;
use App\Models\CarrierService;
use App\Models\CategoryDivision;
use App\Models\ServiceCategory;
use Hyperf\Database\Query\Builder;
use Hyperf\Database\Model\Builder as EloquentBuilder;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Cache;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;

class CarrierServiceQueryEngine
{
    private const CACHE_TTL = 3600;

    private static array $filterMappings = [
        'is_default' => 'is_default',
        'is_international' => 'is_international',
        'cod_available' => 'cod_available',
        'is_shipping_service' => 'is_shipping_service',
        'is_return_service' => 'is_return_service',
        'is_return_available' => 'is_return_available'
    ];

    /**
     * Filter services based on provided criteria with performance optimizations
     */
    public static function filterServices(array $filters): array
    {
        try {
            $cacheKey = 'carrier_services_' . md5(serialize(ksort($filters)));
            $cacheKey = Str::random(12);
            return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($filters) {
                $query = CarrierService::query()
                    ->select(self::optimizeSelectColumns($filters['columns'] ?? ['*']))
                    ->with(self::getEagerLoadRelations($filters));

                self::applyBasicFilters($query, $filters);
                self::applyCategoryFilters($query, $filters);
                self::applyBooleanFilters($query, $filters);

                $services = $query->get();

                return ['success' => true, 'services' => $services];
            });
        } catch (\Throwable $th) {
            Log::error('Error: ', [$th]);
            return ['success' => false];
        }
    }

    /**
     * Match carrier services by cities with fallback strategy
     */
    public static function matchCarrierServicesByCities(FindOptimalCarrierServicesRequest $request): array
    {
        $requestData = $request->validated();
        $queryParams = self::extractQueryParameters($requestData);

        if (!self::validateCityInputs($queryParams)) {
            return ['services' => [], 'match_type' => null];
        }

        $cityIds = self::resolveCityIds($queryParams['fromCities'], $queryParams['toCities']);

        if (!$cityIds) {
            return ['services' => [], 'match_type' => 'no_cities_found'];
        }

        return self::executeMatchingStrategy($cityIds, $queryParams);
    }

    /**
     * Get exact match services - all cities must be supported
     */
    private static function getExactMatchServices(
        array $fromCityIds,
        array $toCityIds,
        array $columns,
        bool $isDefault,
        array $shippingTypes
    ): array {
        $query = self::buildBaseQuery($columns, $isDefault, $shippingTypes)
            ->whereExists(self::buildCityExistsQuery($fromCityIds, 'is_shipper', count($fromCityIds)))
            ->whereExists(self::buildCityExistsQuery($toCityIds, 'is_consignee', count($toCityIds)));

        return $query->get()->toArray();
    }

    /**
     * Get partial match services - any cities can be supported with match scoring
     */
    private static function getPartialMatchServices(
        array $fromCityIds,
        array $toCityIds,
        array $columns,
        bool $isDefault,
        array $shippingTypes
    ): array {
        if (empty($fromCityIds) && empty($toCityIds)) {
            return [];
        }

        $query = self::buildPartialMatchQuery($fromCityIds, $toCityIds, $columns, $isDefault, $shippingTypes);

        return $query->get()->toArray();
    }

    /**
     * Build optimized base query for city matching
     */
    private static function buildBaseQuery(array $columns, bool $isDefault, array $shippingTypes): Builder
    {
        $selectColumns = self::buildSelectColumns($columns);

        return DB::table('carrier_services')
            ->select($selectColumns)
            ->leftJoin('carriers', 'carriers.id', '=', 'carrier_services.carrier_id')
            ->when($isDefault, fn($q) => $q->where('carrier_services.is_default', true))
            ->when(!empty($shippingTypes), function ($q) use ($shippingTypes) {
                self::applyShippingTypesFilters($q, $shippingTypes);
            })
            ->where('carrier_services.is_active', true)
            ->where('carrier_services.is_showable', true);
    }

    /**
     * Build city existence subquery with optimizations
     */
    private static function buildCityExistsQuery(array $cityIds, string $roleColumn, int $expectedCount): \Closure
    {
        return function ($query) use ($cityIds, $roleColumn, $expectedCount) {
            $query->select(DB::raw(1))
                ->from('carrier_city')
                ->whereColumn('carrier_city.carrier_service_id', 'carrier_services.id')
                ->whereIn('carrier_city.city_id', $cityIds)
                ->where("carrier_city.{$roleColumn}", true)
                ->groupBy('carrier_service_id')
                ->havingRaw('COUNT(DISTINCT city_id) = ?', [$expectedCount]);
        };
    }

    /**
     * Build complex partial match query with scoring
     */
    private static function buildPartialMatchQuery(
        array $fromCityIds,
        array $toCityIds,
        array $columns,
        bool $isDefault,
        array $shippingTypes
    ): Builder {
        $baseColumns = self::buildSelectColumns($columns);

        $query = DB::table('carrier_services')
            ->select(array_merge($baseColumns, self::buildMatchingScoreColumns($fromCityIds, $toCityIds)))
            ->leftJoin('carriers', 'carriers.id', '=', 'carrier_services.carrier_id')
            ->when($isDefault, fn($q) => $q->where('carrier_services.is_default', true))
            ->when(!empty($shippingTypes), function ($q) use ($shippingTypes) {
                self::applyShippingTypesFilters($q, $shippingTypes);
            })
            ->where('carrier_services.is_active', true)
            ->where('carrier_services.is_showable', true);

        self::applyPartialMatchConditions($query, $fromCityIds, $toCityIds);

        return $query->orderByDesc('total_matches')
            ->orderByDesc('from_city_matches')
            ->orderByDesc('to_city_matches')
            ->limit(50); // Prevent excessive results
    }

    /**
     * Build select columns with optimizations
     */
    private static function buildSelectColumns(array $columns): array
    {
        if ($columns === ['*']) {
            return ['carrier_services.*', 'carriers.carrier'];
        }

        $baseColumns = array_map(fn($col) => "carrier_services.{$col}", $columns);
        $baseColumns[] = 'carriers.carrier';

        if (in_array('logo', $columns)) {
            $baseColumns[] = DB::raw("CONCAT('" . asset('bolesa-theme/img') . "/', carrier_services.logo) as logo");
        }

        return $baseColumns;
    }

    /**
     * Build matching score columns for partial matches
     */
    private static function buildMatchingScoreColumns(array $fromCityIds, array $toCityIds): array
    {
        $fromCityIdsStr = implode(',', $fromCityIds);
        $toCityIdsStr = implode(',', $toCityIds);

        return [
            DB::raw("(
                SELECT COUNT(DISTINCT city_id) 
                FROM carrier_city cc1 
                WHERE cc1.carrier_service_id = carrier_services.id 
                AND cc1.city_id IN ({$fromCityIdsStr}) 
                AND cc1.is_shipper = true
            ) as from_city_matches"),
            DB::raw("(
                SELECT COUNT(DISTINCT city_id) 
                FROM carrier_city cc2 
                WHERE cc2.carrier_service_id = carrier_services.id 
                AND cc2.city_id IN ({$toCityIdsStr}) 
                AND cc2.is_consignee = true
            ) as to_city_matches"),
            DB::raw("(
                SELECT COUNT(DISTINCT city_id) 
                FROM carrier_city cc1 
                WHERE cc1.carrier_service_id = carrier_services.id 
                AND cc1.city_id IN ({$fromCityIdsStr}) 
                AND cc1.is_shipper = true
            ) + (
                SELECT COUNT(DISTINCT city_id) 
                FROM carrier_city cc2 
                WHERE cc2.carrier_service_id = carrier_services.id 
                AND cc2.city_id IN ({$toCityIdsStr}) 
                AND cc2.is_consignee = true
            ) as total_matches"),
            DB::raw("(
                SELECT JSON_AGG(DISTINCT cities.name_en) 
                FROM carrier_city cc1 
                JOIN cities ON cities.id = cc1.city_id
                WHERE cc1.carrier_service_id = carrier_services.id 
                AND cc1.city_id IN ({$fromCityIdsStr}) 
                AND cc1.is_shipper = true
            ) as matched_from_cities"),
            DB::raw("(
                SELECT JSON_AGG(DISTINCT cities.name_en) 
                FROM carrier_city cc2 
                JOIN cities ON cities.id = cc2.city_id
                WHERE cc2.carrier_service_id = carrier_services.id 
                AND cc2.city_id IN ({$toCityIdsStr}) 
                AND cc2.is_consignee = true
            ) as matched_to_cities")
        ];
    }

    /**
     * Apply partial match filtering conditions
     */
    private static function applyPartialMatchConditions(Builder $query, array $fromCityIds, array $toCityIds): void
    {
        $query->where(function ($q) use ($fromCityIds, $toCityIds) {
            if (!empty($fromCityIds)) {
                $q->whereExists(function ($subQuery) use ($fromCityIds) {
                    $subQuery->select(DB::raw(1))
                        ->from('carrier_city')
                        ->whereColumn('carrier_city.carrier_service_id', 'carrier_services.id')
                        ->whereIn('city_id', $fromCityIds)
                        ->where('is_shipper', true);
                });
            }

            if (!empty($toCityIds)) {
                $q->orWhereExists(function ($subQuery) use ($toCityIds) {
                    $subQuery->select(DB::raw(1))
                        ->from('carrier_city')
                        ->whereColumn('carrier_city.carrier_service_id', 'carrier_services.id')
                        ->whereIn('city_id', $toCityIds)
                        ->where('is_consignee', true);
                });
            }
        });
    }

    /**
     * Extract and validate query parameters from request
     */
    private static function extractQueryParameters(array $requestData): array
    {
        return [
            'fromCities' => $requestData['from_cities'] ?? [],
            'toCities' => $requestData['to_cities'] ?? [],
            'columns' => $requestData['columns'] ?? ['*'],
            'isDefault' => $requestData['is_default'] ?? false,
            'shipping_types' => $requestData['shipping_types'] ?? []
        ];
    }

    /**
     * Validate city inputs
     */
    private static function validateCityInputs(array $queryParams): bool
    {
        return !empty($queryParams['fromCities']) && !empty($queryParams['toCities']);
    }

    /**
     * Resolve city names to IDs with caching
     */
    private static function resolveCityIds(array $fromCities, array $toCities): ?array
    {
        $cacheKey = 'city_ids_' . md5(serialize($fromCities) . serialize($toCities));

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($fromCities, $toCities) {
            $fromCityIds = CityResolver::detectCitiesFromString(
                city_names: $fromCities,
                asCollection: true,
                keys: ['id']
            )->pluck('id')->all();

            $toCityIds = CityResolver::detectCitiesFromString(
                city_names: $toCities,
                asCollection: true,
                keys: ['id']
            )->pluck('id')->all();

            if (empty($fromCityIds) || empty($toCityIds)) {
                return null;
            }

            return compact('fromCityIds', 'toCityIds');
        });
    }

    /**
     * Execute matching strategy with exact -> partial fallback
     */
    private static function executeMatchingStrategy(array $cityIds, array $queryParams): array
    {
        $exactMatchServices = self::getExactMatchServices(
            $cityIds['fromCityIds'],
            $cityIds['toCityIds'],
            $queryParams['columns'],
            $queryParams['isDefault'],
            $queryParams['shipping_types']
        );

        if (!empty($exactMatchServices)) {
            return ['services' => $exactMatchServices, 'match_type' => 'exact'];
        }

        $partialMatchServices = self::getPartialMatchServices(
            $cityIds['fromCityIds'],
            $cityIds['toCityIds'],
            $queryParams['columns'],
            $queryParams['isDefault'],
            $queryParams['shipping_types']
        );

        return ['services' => $partialMatchServices, 'match_type' => 'partial'];
    }

    /**
     * Apply basic filters (id, slug, name, coverage_type)
     */
    private static function applyBasicFilters(EloquentBuilder|Builder $query, array $filters): void
    {
        $isOr = Str::lower($filters['operator'] ?? 'and') === 'or';
        $whereMethod     = $isOr ? 'orWhere' : 'where';
        $whereInMethod   = $isOr ? 'orWhereIn' : 'whereIn';
        $jsonContains    = fn(bool $value) => match (true) {
            $isOr && $value     => 'orWhereJsonContains',
            !$isOr && $value    => 'whereJsonContains',
            $isOr && !$value    => 'orWhereJsonDoesntContain',
            default             => 'whereJsonDoesntContain',
        };

        $query->when(isset($filters['id']), fn($q) => $q->$whereMethod('carrier_services.id', $filters['id']))
            ->when(isset($filters['slugs']), fn($q) => $q->$whereInMethod('carrier_services.slug', $filters['slugs']))
            ->when(isset($filters['name']), fn($q) => $q->$whereMethod('carrier_services.name', 'ILIKE', '%' . $filters['name'] . '%'))
            ->when(isset($filters['carrier']), fn($q) => $q->leftJoin('carriers', 'carriers.id', '=', 'carrier_services.carrier_id')
                ->$whereMethod('carriers.carrier', $filters['carrier']))
            ->when(isset($filters['coverage_type']), fn($q) => $q->$whereMethod('carrier_services.coverage_type', $filters['coverage_type']));

        foreach (['dry', 'cold', 'heavy'] as $type) {
            if (!isset($filters[$type])) continue;
            $division = self::fetchCategoryDivisionMap()[$type];
            [$categoryKey, $categoryValue] = [array_key_first($division), reset($division)];
            $jsonMethod = $jsonContains((bool) $filters[$type]);
            $query->$jsonMethod("service_categories->{$categoryKey}", $categoryValue);
        }
    }

    /**
     * Apply category filters with optimization
     */
    private static function applyCategoryFilters(EloquentBuilder|Builder $query, array $filters): void
    {
        $operator = Str::lower($filters['operator'] ?? 'and') == 'or' ? 'orWhereRaw' : 'whereRaw';
        $query->when(!empty($filters['categories'] ?? []), function ($q) use ($filters, $operator) {
            foreach ($filters['categories'] as $key => $value) {
                $q->$operator("carrier_services.service_categories ->> ? = ?", [$key, $value]);
            }
        });
    }

    private static function applyShippingTypesFilters(EloquentBuilder|Builder $query, array $filters, bool $isReturn = false): void
    {
        $operator = Str::lower($filters['operator'] ?? 'and') == 'or' ? 'orWhereIn' : 'whereIn';
        $query->when(!empty($filters), function ($q) use ($filters, $isReturn, $operator) {
            $typeMap = ShippingService::resolveShippingTypes($filters);
            $service = CarrierService::findAllServicesForType($typeMap, $isReturn);
            $q->$operator('carrier_services.id', $service->pluck('id')->toArray());
        });
    }

    /**
     * Apply boolean filters efficiently
     */
    private static function applyBooleanFilters(EloquentBuilder|Builder $query, array $filters): void
    {
        $operator = Str::lower($filters['operator'] ?? 'and') == 'or' ? 'orWhere' : 'where';
        foreach (self::$filterMappings as $filterKey => $dbColumn) {
            $query->when(
                self::isTruthy($filters, $filterKey),
                fn($q) => $q->$operator("carrier_services.{$dbColumn}", $filters[$dbColumn])
            );
        }
    }

    /**
     * Optimize select columns based on requested fields
     */
    private static function optimizeSelectColumns(array $columns): array
    {
        if ($columns === ['*']) {
            return ['*'];
        }

        return  array_map(fn($key) => "carrier_services.{$key}", array_intersect($columns, [
            "id",
            "carrier_id",
            "slug",
            "name",
            "label_en",
            "label_ar",
            "description",
            "logo",
            "service_ids_for_cities_rel",
            "service_categories",
            "is_default",
            "is_international",
            "is_active",
            "is_showable",
            "cod_available",
            "coverage_type",
            "is_shipping_service",
            "is_return_service",
            "is_return_available",
            "return_service_id",
            "availablity_options",
            "pickup_from_customers",
            "oda_config",
            "av_delivery_loc",
            "branches_opts",
            "weight",
            "requirements",
            "service_notes",
            "created_at",
            "updated_at",
            "drop_off_branches",
        ]));
    }

    /**
     * Get relations to eager load based on filters
     */
    private static function getEagerLoadRelations(array $filters): array
    {
        $relations = [];

        if (isset($filters['with_carriers']) && $filters['with_carriers']) {
            $relations[] = 'carrier:id,carrier';
        }

        if (isset($filters['with_branches']) && $filters['with_branches']) {
            $relations[] = 'branches:id,carrier_service_id,label_en,label_ar,address';
        }

        return $relations;
    }

    private static function fetchCategoryDivisionMap(): array
    {
        // return Cache::remember('category_division_map', self::CACHE_TTL, function () {
        return ServiceCategory::with('categoryDivision')
            ->get()
            ->groupBy('category')
            ->map(function ($categories) {
                return $categories->pluck('id', 'categoryDivision.division')->all();
            })
            ->all();
        // });
    }


    /**
     * Check if filter value is truthy
     */
    private static function isTruthy(array $filters, string $key): bool
    {
        if (is_null(data_get($filters, $key))) return false;
        return is_bool(filter_var($filters[$key], FILTER_VALIDATE_BOOLEAN));
    }
}
