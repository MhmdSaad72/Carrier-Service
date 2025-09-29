<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use App\Models\Scopes\ActiveOnlyScope;
use App\Traits\StatusMappingTrait;
use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Relations\BelongsTo;
use Hyperf\Database\Model\Relations\BelongsToMany;
use Hyperf\Database\Model\Relations\HasMany;

class Carrier extends Model
{
    use StatusMappingTrait;

    protected ?string $table = 'carriers';

    protected array $guarded = ['id'];

    protected array $appends = ['logo_img'];

    protected array $casts = [
        'carrier' => 'string',
        'pickup_location_available' => 'boolean',
        'logo' => 'string',
        'request_urls' => 'json',
        'user_label_en' => 'string',
        'user_label_ar' => 'string',
        'active' => 'boolean',
        'aliases' => 'json'
    ];


    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    public function booted()
    {
        static::addGlobalScope(new ActiveOnlyScope);
        // static::addGlobalScope(new AssignedCarriers);
        //self::setHiddenAttrs();
    }

    public static function resolveInstance(null|int|string|self $param, $ignore_global_scopes = false): null|self|Model
    {
        if (empty($param)) return null;
        if ($param instanceof self) return $param;
        if ($ignore_global_scopes) {
            return (is_numeric($param)) ? self::withoutGlobalScopes()->find($param) : self::query()->withoutGlobalScopes()->whereCarrier(strtolower($param))->first();
        } else {
            return (is_numeric($param)) ? self::find($param) : self::query()->whereCarrier(strtolower($param))->first();
        }
    }

    public function scopeAssigned(Builder $query): void
    {
        /** @var User $user */
        $user = auth()->check() ? auth()->user() : null;

        if (isset($user) && !(bool) $user->is_admin) {
            $excluded_services = $user->shipSettings?->excluded_services ?? null;
            $av_carries = (!empty($excluded_services))
                ? CarrierService::query()->whereNotIn('id', $excluded_services)->distinct()
                ->pluck('carrier_id')->toArray() : null;
            if (!empty($av_carries)) $query->whereIn('id', $av_carries);
        }
    }

    public function getUserLabelAttribute()
    {
        $field = "user_label_" . app()->getLocale();
        return $this->$field;
    }

    // public function awbs(): HasMany
    // {
    //     return $this->hasMany(ShippingAwb::class, 'carrier_id');
    // }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class,  'carrier_city')->withPivot(
            'city_name_en',
            'city_name_ar',
            'applicable_for_pickup',
            'region_entity',
            'remarks',
            'is_shipper',
            'is_consignee',
            'country_id',
            'carrier_service_id'
        );
    }

    public function getLogoImgAttribute()
    {
        return $this->logo;
    }

    public function getDefaultService(): mixed
    {
        return $this->defaultService ??
            (
                $this->carrier_services->sortByDesc('is_default')->first() ??
                ($this->carrier_services->count() > 0 ? $this->carrier_services?->active()?->showable()?->shipping()?->first() : null)
            );
    }

    public function defaultService(): BelongsTo
    {
        return $this->belongsTo(CarrierService::class, 'def_service_id');
    }

    public function carrier_services(): HasMany
    {
        return $this->hasMany(CarrierService::class, 'carrier_id');
    }

    public function findServiceByTypes(array $types, $is_return = false)
    {
        $query = CarrierService::where('carrier_id', $this->id)
            ->when($is_return, fn($q) => $q->where('is_return_service', true), fn($q) => $q->shipping());
        $categories = ServiceCategory::query()->whereIn('category', array_values($types))->pluck('id', 'category');
        $types = array_map(fn($c) => $categories[$c], $types);
        foreach ($types as $div => $cat) {
            $query->appliesCategory($div, $cat);
        }
        return $query->first() ?? null;
    }
}
