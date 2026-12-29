<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A phone that can receive Firebase messages for the person signed in on it. */
class NaijaKitchenDevice extends Model
{
    protected $fillable = ['naija_kitchen_user_id', 'token', 'platform'];

    protected $hidden = ['token'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }
}
