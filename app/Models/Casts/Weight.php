<?php

declare(strict_types=1);

namespace App\Models\Casts;

use Hyperf\Contract\CastsAttributes;
use Hypervel\Support\Facades\Crypt;

class Weight implements CastsAttributes
{

    public function __construct() {}

    /**
     * Cast the given value.
     *
     * @param  Hyperf\Database\Model\Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array  $attributes
     * @return mixed
     */
    public function get($model, string $key, $value, array $attributes)
    {
        return (!is_null($value)) ? Crypt::decrypt($value) : null;
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  Hyperf\Database\Model\Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array  $attributes
     * @return mixed
     */
    public function set($model, string $key, $value, array $attributes)
    {
        return (!is_null($value)) ? Crypt::encrypt($value) : null;
    }
}
