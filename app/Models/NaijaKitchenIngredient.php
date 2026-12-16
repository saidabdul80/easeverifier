<?php

namespace App\Models;

use App\Services\NaijaKitchen\RecipeCatalogue;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NaijaKitchenIngredient extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenIngredientFactory> */
    use HasFactory;

    public const GROUPS = [
        'Vegetables',
        'Leaves',
        'Meat, fish and eggs',
        'Rice, beans, yam and swallow',
        'Spices and seasoning',
        'Oil, milk and baking',
        'Fruit and drinks',
        'Other',
    ];

    protected $fillable = ['name', 'group', 'keeps_days', 'is_basic'];

    protected static function booted(): void
    {
        static::saved(fn () => RecipeCatalogue::forget());
        static::deleted(fn () => RecipeCatalogue::forget());
    }

    protected function casts(): array
    {
        return ['keeps_days' => 'integer', 'is_basic' => 'boolean'];
    }
}
