<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaijaKitchenEvent extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenEventFactory> */
    use HasFactory;

    public const APP_OPEN = 'app_open';

    public const RECIPE_VIEW = 'recipe_view';

    public const WEEK_PLANNED = 'week_planned';

    public const LIST_CREATED = 'list_created';

    /** "What can I cook?" was used. What is in someone's stock stays on their phone. */
    public const COOK_SEARCH = 'cook_search';

    public const RECIPE_COOKED = 'recipe_cooked';

    public const TYPES = [self::APP_OPEN, self::RECIPE_VIEW, self::WEEK_PLANNED, self::LIST_CREATED, self::COOK_SEARCH, self::RECIPE_COOKED];

    protected $fillable = ['naija_kitchen_user_id', 'uuid', 'type', 'recipe_id', 'recipe_title', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(NaijaKitchenUser::class, 'naija_kitchen_user_id');
    }
}
