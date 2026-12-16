<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaijaKitchenFeedback extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenFeedbackFactory> */
    use HasFactory;

    public const CATEGORIES = ['idea', 'problem', 'recipe', 'other'];

    protected $table = 'naija_kitchen_feedback';

    protected $fillable = ['naija_kitchen_user_id', 'uuid', 'category', 'message', 'app_version', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }
}
