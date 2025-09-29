<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Model;
use Hyperf\Database\Model\Relations\MorphTo;

class ObjMapping extends Model
{
    public ?string $table = 'objects_mapping';
    public bool $timestamps = false;
    public array $guarded = ['id'];

    protected array $casts = [
        'mappable_type' => 'string', //carriers, stores, stores_platforms implements ContainsMappable
        'direction' => 'string', //bolesa_to_mappable or mappable_to_bolesa
        'object_type' => 'string',
        'custom_ship_cats' => 'string',
        'is_default' => 'boolean',
        'map_obj' => 'json'
    ];

    public static array $rules = [
        'mappable_type' => 'required|string|max:255',
        'mappable_id' => 'required|integer',
        'direction' => 'required|string|max:255|in:bolesa_to_mappable,mappable_to_bolesa',
        'object_type' => 'nullable|string|max:255', //order_status, shipment_status, tag, category
        'is_default' => 'required|boolean',
        'custom_ship_cats' => 'nullable|string|required_id:is_default,0', //required if is_default = false, ex:odd statuses
        'map_obj' => 'required'
    ];

    public function mappable(): MorphTo
    {
        return $this->morphTo();
    }
}
