<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use App\Services\LocationsControlServices\ServicableAreasChecker;
use Hyperf\Database\Model\Relations\BelongsTo;

class ServicableArea extends Model
{
    public ?string $table = 'servicable_areas';

    public array $guarded = ['id'];

    protected array $casts = [
        'area_label' => 'string',
        'area_points' => 'json',
        'active' => 'boolean'
    ];

    public static array $rules = [
        'area_label' => 'required|string|max:255',
        'area_points' => 'required|string',
        'fall_back_city_id' => 'required',
        'created_at' => 'nullable',
        'updated_at' => 'nullable'
    ];

    public function fallBackCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'fall_back_city_id');
    }

    public function isPointInArea(array $point): bool
    {
        $checker = new ServicableAreasChecker($this->area_points);
        return $checker->pointInPolygon($point);
    }
}
