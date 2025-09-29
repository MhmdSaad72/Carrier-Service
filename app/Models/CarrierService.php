<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\CSrvClientInterface;
use App\Models\Casts\SerializedCast;
use App\Models\Model;
use App\Resource\BranchesResource;
use App\Services\CityResolver;
use App\Services\LocationsControlServices\CityService;
use App\ShipmentServicesHandlers\Objects\BranchesResObject;
use App\Traits\StatusMappingTrait;
use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Relations\BelongsTo;
use Hyperf\Database\Model\Relations\HasMany;
use Hypervel\Http\Resources\Json\AnonymousResourceCollection;
use Hypervel\Support\Facades\DB;
use Hypervel\Support\Facades\Log;
use Hypervel\Support\Str;

class CarrierService extends Model
{
    use StatusMappingTrait;

    protected ?string $table = 'carrier_services';
    /**
     * The attributes that are mass assignable.
     */
    protected array $guarded = ['id'];


    protected array $hidden = ['handler_class', 'initiator_class', 'service_config'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'carrier_id' => 'integer',
        'slug' => 'string',
        'name' => 'string',
        'label_en' => 'string',
        'label_ar' => 'string',
        'description' => SerializedCast::class,
        'logo' => 'string',
        'service_config' => 'json',
        'service_categories' => 'json',
        'handler_class' => 'string',
        'is_default' => 'boolean',
        'is_international' => 'boolean',
        'is_active' => 'boolean',
        'base_cc_price' => 'float',
        'base_cod_price' => 'float',
        'cod_available' => 'boolean',
        'service_notes' => SerializedCast::class,
        'coverage_type' => 'string',
        'is_return_available' => 'boolean',
        'is_return_service' => 'boolean',
        'return_service_id' => 'integer',
        'pickup_from_customers' => SerializedCast::class,
        'drop_off_branches' => SerializedCast::class, //ServiceBranchesData Object
        'av_delivery_loc' => 'json',
        'branches_opts' => SerializedCast::class, //ServiceBranchesOpts
        'weight' => SerializedCast::class,
        'requirements' => SerializedCast::class,
        'sys_config_id' => 'integer',
        'oda_config' => SerializedCast::class,
        'availablity_options' => SerializedCast::class,
        'is_shipping_service' => 'boolean',
        'is_showable' => 'boolean',
        'initiator_class' => 'string',
        'service_ids_for_cities_rel' => 'json',
    ];

    protected array $appends = [
        'cold',
        'dry',
        'standard_delivery',
        'odd',
        'heavy',
        'oda_supported',
        'pickup_supported',
        'branch_dropoff_available',
        'home_delivery_available',
        'branch_delivery_available',
    ];

    public function booted()
    {
        static::addGlobalScope('ActiveShowable', function (Builder $builder) {
            $builder->where('is_active', 't')->where('is_showable', 't');
        });
    }

    public static function resolveInstance(null|int|string|self $param): null|self|Model
    {
        if (empty($param)) return null;
        if ($param instanceof self) return $param;
        return (is_numeric($param))
            ? self::find($param)
            : (self::query()->where('slug', strtolower($param))->first() ??
                self::query()->orWhereRaw("LOWER(name) = LOWER('{$param}')")->first()
            );
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class, 'carrier_service_id');
    }


    public function getHandlerClient($initiateFor = 'create'): ?CSrvClientInterface
    {
        $handler = $this->handler_class ?? $this->carrier->handler_class;
        $lastSuffix = Str::afterLast(($this->handler_class ?? $this->carrier->handler_class), '\\');
        try {
            return app($lastSuffix, ['initiateFor' => $initiateFor, 'service' => $this]);
        } catch (\Throwable $th) {
            return new ($handler)($initiateFor, $this);
        }
    }

    public function mapStatus(string|int $status): string
    {
        $mapObject = $this->mappingStatuses()?->first()->map_obj;
        foreach ($mapObject as $mappable) {
            $mappable_status = is_string($mappable['src']['slug']) ? strtolower($mappable['src']['slug']) : $mappable['src']['slug'];
            $matching_status = is_string($status) ? strtolower($status) : $status;
            if ($mappable_status == $matching_status) {
                return $mappable['dest']['slug'];
            }
        }
        return 'NO STATUS';
    }

    public function scopeCitiesBased($query)
    {
        return $query->where('coverage_type', 'cities_based');
    }

    public function scopeInternational($query)
    {
        return $query->where('is_international', true);
    }

    public function scopeDomestic($query)
    {
        return $query->where('is_international', false);
    }

    public function scopeShipping($query)
    {
        return $query->where('is_shipping_service', true);
    }

    public function scopeReturn($query)
    {
        return $query->where('is_return_service', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true)->where('is_active', true)->where('is_showable', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeShowable($query)
    {
        return $query->where('is_showable', true);
    }

    public function scopeAppliesCategory(Builder $query, string $division, int|string $category)
    {
        $category = is_numeric($category) ? $category : DB::table('service_categories')->where('category', $category)->first()?->id;
        if (!empty($category)) {
            return $query->whereJsonContains("service_categories->{$division}", $category);
        }
        throw new \Exception('Category Not Found');
    }

    public function scopeDry(Builder $query)
    {
        return $query->whereJsonContains("service_categories->temp", 6);
    }

    public function scopeOdd(Builder $query)
    {
        return $query->whereJsonContains("service_categories->time", 5);
    }

    public function scopeCold(Builder $query)
    {
        return $query->whereJsonContains("service_categories->temp", 7);
    }

    public function getLogoAttribute($value)
    {
        return asset("bolesa-theme/img/{$value}");
    }

    public function getServicableAreasIdsAttribute($value)
    {
        return ServicableArea::query()->select('id')->where('carrier_service_id', $this->id)->pluck('id')->toArray();
    }

    // public function getEnabledForUserAttribute()
    // {
    //     if (!empty($excluded = excludedServicesIds())) return !in_array($this->id, $excluded);
    //     return true;
    // }

    // public function scopeEnabledForUser(Builder $query)
    // {
    //     if (!empty($excluded = excludedServicesIds())) {
    //         $query->whereNotIn('id', $excluded);
    //     }
    //     return $query;
    // }


    public function namedServiceCategories(): array
    {
        return array_map(fn($v) => ServiceCategory::find($v)->category, $this->service_categories ?? []);
    }

    public function hasServiceCategory(string|int $category, ?string $division = null): bool
    {
        $namedCategories = is_string($category) ? $this->namedServiceCategories() : $this?->service_categories;
        return isset($division, $namedCategories) ? $namedCategories[$division] == $category : in_array($category, $namedCategories ?? []);
    }

    public function pickupAvailableForCity(null|string|int|City $city): bool
    {
        $res = $this->getCityRelData($city);
        if (empty($res)) return false;
        return $res?->applicable_for_pickup && $res->is_shipper;
    }
    public function shippingAvailableForCity(null|string|int|City $city): bool
    {
        $res = $this->getCityRelData($city);
        if (empty($res)) return false;
        return $res?->is_shipper;
    }

    public function receivingAvailableForCity(null|string|int|City $city): bool
    {
        $res = $this->getCityRelData($city);
        if (empty($res)) return false;
        return $res?->is_consignee;
    }

    public function getCityRelData(null|string|int|City $city): ?object
    {
        $cityId = match (true) {
            empty($city) => null,
            ($city instanceof City) => $city->id,
            (is_numeric($city)) => $city,
            default => City::resolveInstance($city)?->id
        };

        if (empty($cityId)) return null;

        $res = DB::table('carrier_city')->where('city_id', $cityId)
            ->whereIn('carrier_service_id', $this->service_ids_for_cities_rel)
            ->get();

        return ($res->where('carrier_service_id', $this->id)->count() > 0)
            ? $res->where('carrier_service_id', $this->id)->first()
            : $res?->first();
    }


    public function getColdAttribute(): bool
    {
        return $this->hasServiceCategory(7, 'temp');
    }

    public function getDryAttribute(): bool
    {
        return $this->hasServiceCategory(6, 'temp');
    }

    public function getStandardDeliveryAttribute(): bool
    {
        return $this->hasServiceCategory(3, 'time');
    }

    public function getOddAttribute(): bool
    {
        return $this->hasServiceCategory(5, 'time');
    }

    public function getOdd(): bool
    {
        return $this->odd;
    }
    public function getHeavyAttribute(): bool
    {
        return $this->hasServiceCategory(9, 'weight');
    }

    public function getOdaSupportedAttribute(): bool
    {
        return $this->oda_config?->available ?? false;
    }

    public function getPickupSupportedAttribute(): bool
    {
        return $this->pickup_from_customers?->available ?? false;
    }

    public function getBranchDropoffAvailableAttribute(): bool
    {
        return $this?->pickup_from_customers?->branch_dropoff_available ?? false;
    }

    public function getHomeDeliveryAvailableAttribute(): bool
    {
        return array_search('home', $this?->av_delivery_loc ?? []) !== false;
    }

    public function getBranchDeliveryAvailableAttribute(): bool
    {
        return array_search('branch', $this->av_delivery_loc ?? []) !== false;
    }

    public static function buildTypesQuery(array $types, $is_return = false)
    {
        $query = self::query()->when($is_return, fn($q) => $q->where('is_return_service', true), fn($q) => $q->shipping());
        $categories = ServiceCategory::query()->whereIn('category', array_values($types))->pluck('id', 'category');
        $types = array_map(fn($c) => $categories[$c], $types);
        foreach ($types as $div => $cat) {
            $query->appliesCategory($div, $cat);
        }
        return $query;
    }

    public static function findServiceByTypes(array $types, $is_return = false)
    {
        $query = self::buildTypesQuery($types, $is_return);
        return $query->first() ?? null;
    }

    public static function findAllServicesForType(array $types, $is_return = false)
    {
        $query = self::buildTypesQuery($types, $is_return);
        return $query->get() ?? null;
    }


    public function serviceBranches(array $params = [], $paginated = false, $return_ids = false): null|array|AnonymousResourceCollection|BranchesResObject
    {
        $opts = $this->branches_opts;
        if (empty($opts)) return null;
        if ($opts?->format == 'url') {
            return $return_ids ? null : (new BranchesResObject($opts->format, $this->drop_off_branches?->data))->toArray();
        }
        #Filteration Parameters
        $params = array_filter($params, fn($k) => in_array($k, $opts->callback_parameters ?? []), ARRAY_FILTER_USE_KEY);

        $callBack = $opts->branches_values_callback;

        if ($opts->format == 'array') {
            if ($opts->stored_in_drop_off_branches) {
                $res = $this->drop_off_branches?->data;
                if (empty($res)) return null;
            }
            if (!empty($callBack)) {
                // Should Return Array With Columns & Data
                return $this->$callBack($params);
            }
            $columns = array_map(fn($v) => array_keys((is_object($v) ? get_object_vars($v) : $v)), $res);
            return new BranchesResObject($opts->format, ['columns' => $columns, 'data' => $res]);
        }
        if (in_array($opts->format, ['relation_by_service', 'relation_by_carrier'])) {
            $branches = Branch::query()->where('carrier_id', $this->carrier_id)
                ->when($opts->format == 'relation_by_service', fn($q) => $q->where('carrier_service_id', $this->id));

            if (!empty($params)) {
                $branches->when($params['search'] ?? false, fn($q) => $q->where(function ($q) use ($params) {
                    $q->orWhere('sa_short_address', 'like', '%' . $params['search'] . '%')
                        ->orWhere('label_en', 'like', '%' . $params['search'] . '%')
                        ->orWhere('label_ar', 'like', '%' . $params['search'] . '%')
                        ->orWhere('address', 'like', '%' . $params['search'] . '%');
                }));

                if (isset($params['city']) || isset($params['city_id'])) {
                    $cities = isset($params['city_id'])
                        ? [$params['city_id']]
                        : (is_numeric($params['city']) ? [$params['city']] : [CityResolver::detectCitiesFromString(city_names: $params['city'], keys: ['id'])?->id]);
                    $cities = array_filter($cities);

                    if (!empty($cities)) {
                        $citiesInDepth = DB::table('carrier_city')
                            ->where('country_id', localCountry()?->id)
                            ->whereIn('city_id', $cities)
                            /*->where('carrier_id', $this->carrier_id)
                            ->where('carrier_service_id', $this->service_ids_for_cities_rel)*/
                            ->select('city_id', 'parent_city_id')->get();
                        $citiesInDepthIds = array_unique(array_merge($citiesInDepth->pluck('city_id')->toArray(), $citiesInDepth->pluck('parent_city_id')->toArray()));
                        $citiesInDepthIds = array_filter($citiesInDepthIds);
                        $citiesInDepthQry = empty($citiesInDepth) ? null : DB::table('carrier_city')->select('city_id')
                            ->whereIn('city_id', $citiesInDepthIds)
                            ->orWhereIn('parent_city_id', $citiesInDepthIds)
                            ->distinct()->toRawSql();

                        $branches->when(!empty($citiesInDepthQry), fn($q) => $q->whereRaw("city_id IN ({$citiesInDepthQry})"));
                    }
                }
            }
            $branches->orderBy('id');

            if ($return_ids) {
                return $branches->select('id')->pluck('id')->toArray();
            }
            $final_arr = ['format' => $opts->format];

            if ($paginated) {
                $branches = $branches->paginate(request()->input('per_page', 20), page: request()->input('page', 1));
                $final_arr['pagination'] =  [
                    'from' => $branches->firstItem(),
                    'to' => $branches->lastItem(),
                    'total' => $branches->total(),
                    'last_page' => $branches->lastPage(),
                    'per_page' => $branches->perPage(),
                ];
            } else {
                $branches = $branches->get();
            }
            $final_arr['branches'] = BranchesResource::collection($branches);
            return !empty($callBack) ? $this->$callBack($branches, $params) : $final_arr;
        }
        return [];
    }

    public function standard_price()
    {
        if ($this->requirements->has_dynamic_pricing) {
            return [
                'DP' => [
                    'label' => 'Dynamic Pricing',
                    'tooltip' => 'يتم احتساب سعر الشحنة تلقائياً عند الإنشاء (لايوجد تحديد مسبق)',
                    'value' => 'Auto'
                ]
            ];
        }
        $user = auth()->check() ? auth()->user() : null;
        return [
            'CC' => [
                'label' => 'مسبق الدفع',
                'tooltip' => 'الشحنات مسبقة الدفع',
                'value' => !is_null($user) ? $user->plan->awb_price($this, 'cc', $user) : $this->base_cc_price
            ],
            'COD' => [
                'label' => 'Dynamic Pricing',
                'tooltip' => 'شحنات الدفع عند الاستلام',
                'value' => !is_null($user) ? $user->plan->awb_price($this, 'cod', $user) : $this->base_cod_price
            ]
        ];
    }
}
