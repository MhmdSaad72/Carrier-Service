<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use Hyperf\Database\Model\Builder;
use Hypervel\Support\Facades\Auth;
use Hypervel\Support\Facades\DB;

class ServiceCategory extends Model
{
    public ?string $table = 'service_categories';

    public array $guarded = ['id'];

    protected array $casts = [
        'category' => 'string',
        'label_en' => 'string',
        'label_ar' => 'string',
        'services_count' => 'integer',
        'applied_on_ids' => 'json'
    ];
    protected array $with = ['categoryDivision:id,allow_multi'];

    public function booted()
    {
        static::addGlobalScope('Active', function (Builder $builder) {
            $builder->where('active', true);
        });

        static::addGlobalScope('JoinDivisions', function (Builder $builder) {
            $countJoinsQry = '(SELECT COUNT(*) as services_count FROM public.carrier_services where (service_categories->division)::numeric = service_categories.id) as services_count ';
            $builder->select(['service_categories.*'])
                ->addSelect(['services_count' => DB::raw($countJoinsQry)])
                // ->addSelect(['applied_on_ids' => DB::raw('(SELECT "public".get_applied_services(service_categories.id)::json) as applied_on_ids')])
                ->addSelect(['division' => 'category_divisions.division'])
                ->whereRaw('(SELECT COUNT(*) FROM public.carrier_services where (service_categories->division)::numeric = service_categories.id) > 0')
                ->leftJoin('category_divisions', 'category_divisions.id', '=', 'service_categories.category_division_id');
        });
        //static::addGlobalScope(AppliedOnCarrierServices::class);
    }

    public function categoryDivision()
    {
        return $this->belongsTo(CategoryDivision::class, 'category_division_id');
    }

    /**
     * Get Another Categories Applied With This Category
     **/
    public function applicable_with()
    {
        $appliedOn = CarrierService::query()->active()->showable()->shipping()
            ->whereJsonContains("service_categories->{$this->categoryDivision->division}", $this->id)
            ->get(['service_categories'])->pluck('service_categories')->toArray();
        foreach ($appliedOn as $k => $value) unset($appliedOn[$k][$this->categoryDivision->division]);
        return $appliedOn;
    }

    public function scopeAppliedOnIds(Builder $query)
    {
        return $query->addSelect([
            'applied_on_ids' => DB::raw('(SELECT "public".get_applied_services(service_categories.id)::json) as applied_on_ids')
        ]);
    }

    public function getIconAttribute($value)
    {
        if (empty($value)) return "bolesa-theme/img/service_category_default.png";
        $v = json_decode($value, true);
        if (is_array($v)) {
            return (Auth::getDefaultDriver() == 'web') ? $v['web'] : "bolesa-theme/img/{$v['mobile']}";
        }
        return $value;
    }
}
