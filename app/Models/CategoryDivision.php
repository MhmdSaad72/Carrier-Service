<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Relations\HasMany;
use Hypervel\Support\Facades\Auth;

class CategoryDivision extends Model
{
    public ?string $table = 'category_divisions';

    protected array $guarded = ['id'];

    protected array $casts = [
        'division' => 'string',
        'allow_multi' => 'boolean',
        'showable' => 'boolean',
        //'primary_exists' => 'boolean',
        'label_en' => 'string',
        'label_ar' => 'string',
        'desc_en' => 'string',
        'desc_ar' => 'string',
        //'icon' => 'string'
    ];

    public function booted()
    {
        static::addGlobalScope('showable', function (Builder $builder) {
            $builder->where('showable', true);
        });
    }

    public function serviceCategories(): HasMany
    {
        return $this->hasMany(ServiceCategory::class, 'category_division_id');
    }

    public function scopeShowable($query)
    {
        return $query->has('serviceCategories');
    }

    public function getIconAttribute($value)
    {
        if (empty($value)) return "/bolesa-theme/img/service_category_default.png";
        $v = json_decode($value, true);
        if (is_array($v)) {
            return (Auth::getDefaultDriver() == 'web') ? $v['web'] : "/bolesa-theme/img/{$v['mobile']}";
        }
        return $value;
    }
}
