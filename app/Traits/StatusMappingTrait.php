<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\ObjMapping;
use Hyperf\Database\Model\Relations\MorphMany;

trait StatusMappingTrait
{
    public function mappingStatuses(): MorphMany
    {
        return $this->morphMany(ObjMapping::class, 'mappable');
    }
}
