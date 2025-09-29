<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Casts\SerializedCast;
use App\Models\Model;
use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Relations\BelongsTo;

class Branch extends Model
{
    protected ?string $table = 'branches';

    protected array $guarded = ['id'];

    protected array $casts = [
        'src_identifier' => 'json',
        'api_data' => 'json',
        'location' => 'json'
    ];

    public static function getBranchForCarrierCity(mixed $carrier, mixed $city): ?self
    {
        $carrier_id = is_numeric($carrier) ? $carrier : Carrier::resolveInstance($carrier)?->id;
        $city_id = is_numeric($city) ? $city : Carrier::resolveInstance($carrier)?->id;
        return !isset($carrier_id, $city_id) ? null : self::where('carrier_id', $carrier_id)
            ->where('city_id', $city_id)
            ->first();
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function carrier_service(): BelongsTo
    {
        return $this->belongsTo(CarrierService::class);
    }

    public function scopeLocal(Builder $query)
    {
        return $query->where('country_id', localCountry()?->id);
    }

    public function getSrcIdValue(): int|string|null
    {
        $v = data_get($this->api_data, data_get($this->src_identifier, 'key')) ?? null;
        return empty($v) ? null : ((data_get($this->src_identifier, 'type', 'int') == 'int') ? (int) $v : (string) $v);
    }
}
