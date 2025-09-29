<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Relations\HasMany;

class Country extends Model
{
    public ?string $table = 'countries';

    public array $guarded = ['id'];

    protected array $casts = [
        'country_en' => 'string',
        'country_ar' => 'string',
        'iso_2' => 'string',
        'iso_3' => 'string',
        'phone_code' => 'string',
        'currency_code' => 'string',
        'currency_en' => 'string',
        'currency_ar' => 'string'
    ];

    public static array $rules = [
        'country_en' => 'required|string|max:255',
        'country_ar' => 'required|string|max:255',
        'iso_2' => 'required|string|max:255',
        'iso_3' => 'required|string|max:255',
        'phone_code' => 'required|string|max:255',
        'currency_code' => 'nullable|string|max:255',
        'currency_en' => 'nullable|string|max:255',
        'currency_ar' => 'nullable|string|max:255',
        'created_at' => 'nullable',
        'updated_at' => 'nullable'
    ];

    public function booted()
    {
        static::addGlobalScope('supported', function (Builder $builder) {
            $builder->whereIn('id', function ($query) {
                $query->select('country_id')
                    ->distinct()
                    ->from('carrier_city');
            });
        });
    }


    public static function resolveInstance(null|int|string|self $param = null): null|self|Model
    {
        if (empty($param)) return null;
        if ($param instanceof self) return $param;
        return (is_numeric($param))
            ? self::find($param)
            : self::query()->where('iso_2', strtoupper($param))->orWhere('iso_3', strtoupper($param))->first();
    }



    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'country_id');
    }
}
