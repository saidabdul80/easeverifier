<?php

namespace App\Casts;

use App\Services\Verification\VerificationPhotoStore;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * JSON array cast for verification responses that keeps photos out of the database:
 * inline base64 images go to storage on write, and come back as signed URLs on read.
 */
class VerificationResponseData implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        $data = json_decode((string) $value, true);

        return is_array($data) ? app(VerificationPhotoStore::class)->hydrate($data) : $data;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            $store = app(VerificationPhotoStore::class);
            [$value] = $store->extract(
                $store->dehydrate($value),
                $attributes['reference'] ?? null,
                $attributes['user_id'] ?? null,
            );
        }

        return json_encode($value);
    }
}
