<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use App\Services\CityResolver;
use App\Services\LocationsControlServices\CityService;
use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Relations\BelongsTo;
use Hyperf\Database\Model\Relations\BelongsToMany;
use Hyperf\Database\Model\Relations\HasMany;
use Hypervel\Database\Eloquent\Collection;
use Hypervel\Support\Facades\DB;

class City extends Model
{
    protected ?string $table = 'cities';

    protected array $guarded = ['id'];

    protected array $casts = [
        'applicable_for_pickup' => 'boolean',
        'search_values' => 'json',
    ];

    public static function resolveInstance(null|int|string|self $city): null|self|Model
    {
        return match (true) {
            is_null($city), $city === '' => null,
            $city instanceof self => $city,
            is_numeric($city) => self::find($city),
            default => CityResolver::detectCitiesFromString(city_names: $city),
        };
    }

    public function parent_city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'parent_city_id');
    }

    public function child_cities(): HasMany
    {
        return $this->hasMany(City::class, 'parent_city_id');
    }

    /**
     * Get the carriers that belong to the city.
     */
    public function carriers(): BelongsToMany
    {
        return $this->belongsToMany(Carrier::class, 'carrier_city', 'city_id', 'carrier_id')->withPivot(
            'carrier_service_id',
            'city_name_en',
            'city_name_ar',
            'applicable_for_pickup',
            'region_entity',
            'remarks',
            'is_shipper',
            'is_consignee',
            'country_id',
            'parent_city_id'
        );
    }

    public function carrier_services(): BelongsToMany
    {
        return $this->belongsToMany(CarrierService::class, 'carrier_city')->withPivot(
            'carrier_id',
            'city_name_en',
            'city_name_ar',
            'applicable_for_pickup',
            'region_entity',
            'remarks',
            'is_shipper',
            'is_consignee'
        );
    }

    public function getAllSupportedService($onlyIds = false, bool $as_array = true): array|Collection
    {
        $allRelatedIds = DB::table('carrier_city')->where('city_id', $this->id)->select('carrier_service_id')->distinct()
            ->pluck('carrier_service_id')->toArray();
        // $excluded = clean_filter_array(array_merge($allRelatedIds, excludedServicesIds()));
        $excluded = clean_filter_array($allRelatedIds);
        $remainingServices = DB::table('carrier_services')->whereNotIn('id', $excluded)
            ->select('id', 'service_ids_for_cities_rel')
            ->get()
            ->filter(fn($s) => count(array_intersect(
                (is_string($s->service_ids_for_cities_rel) ? json_decode($s->service_ids_for_cities_rel, true) : $s->service_ids_for_cities_rel) ?? [],
                $allRelatedIds ?? []
            )) > 0)
            ->pluck('id')->toArray();

        $allIds = clean_filter_array(array_merge($allRelatedIds, $remainingServices));
        $sellect_arr = ['id', 'slug', 'is_active', 'service_ids_for_cities_rel', 'logo', 'label_en', 'label_ar', 'availablity_options', 'service_categories', 'is_return_service', 'is_return_available', 'weight'];
        $res = ($onlyIds) ? $allIds : CarrierService::query()->select($sellect_arr)
            ->whereIn('id', $allIds)->orderBy('id', 'asc')->get()
            ->transform(function ($s) {
                $s->city_rel_data = $s->getCityRelData($this->id);
                return $s;
            });
        return !$as_array ? $res : ($onlyIds ? $res : $res->toArray());
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function scopeLocal(Builder $query)
    {
        return $query->where('country_id', localCountry()?->id);
    }
}
