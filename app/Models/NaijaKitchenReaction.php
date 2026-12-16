<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaijaKitchenReaction extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenReactionFactory> */
    use HasFactory;

    protected $fillable = ['naija_kitchen_user_id', 'recipe_id', 'recipe_title', 'liked', 'rating'];

    protected function casts(): array
    {
        return ['liked' => 'boolean', 'rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }
}
