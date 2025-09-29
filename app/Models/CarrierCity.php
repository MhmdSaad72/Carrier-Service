<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use Hyperf\Database\Model\Relations\BelongsTo;

class CarrierCity extends Model
{
    public ?string $table = 'carrier_city';

    protected array $guarded = ['id'];
    protected array $appends = ['is_default_city_info'];
    protected array $with = ['city'];
    protected array $casts = ['remarks' => 'object'];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    public function getIsDefaultCityInfoAttribute()
    {
        return $this->city_name_en == $this->city->name_en && $this->city_name_ar == $this->city->name_ar;
    }
}
