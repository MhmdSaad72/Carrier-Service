<?php

declare(strict_types=1);

namespace App\Models\Casts;

use Hyperf\Contract\CastsAttributes;
use Hypervel\Support\Facades\Crypt;

class SensetiveArray implements CastsAttributes
{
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
        return (!is_null($value)) ? json_decode(Crypt::decrypt($value), true) : null;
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
        return (!is_null($value)) ? Crypt::encrypt(json_encode($value)) : null;
    }
}
