<?php

namespace App\Domain\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<float[]|null, float[]|null>
 */
class Vector implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value, '[]');

        if ($trimmed === '') {
            return [];
        }

        return array_map(floatval(...), explode(',', $trimmed));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return '['.implode(',', array_map(floatval(...), $value)).']';
    }
}
