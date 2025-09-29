<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use Hyperf\Database\Model\Builder;
use Hyperf\Database\Model\Model;
use Hyperf\Database\Model\Scope;

class ActiveOnlyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  Hyperf\Database\Model\Builder  $builder
     * @param  Hyperf\Database\Model\Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('active', '=', true);
    }
}
