<?php

namespace App\Models;

use App\Services\NaijaKitchen\RecipeCatalogue;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NaijaKitchenRecipe extends Model
{
    /** @use HasFactory<\Database\Factories\NaijaKitchenRecipeFactory> */
    use HasFactory;

    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const HIDDEN = 'hidden';

    public const STATUSES = [self::DRAFT, self::PUBLISHED, self::HIDDEN];

    /** The app has an icon and colour for each of these, so a new one needs an app update. */
    public const CATEGORIES = [
        'Rice Dishes',
        'Beans Dishes',
        'Yam, Plantain, Cocoyam & Cassava',
        'Swallows',
        'Soups',
        'Stews & Sauces',
        'Pepper Soups',
        'Meat & Fish',
        'Breakfast & Quick Meals',
        'Snacks & Small Chops',
        'Cakes & Sweets',
        'Drinks',
        'Spices & Preserving',
    ];

    /** How the app may use the dish when it fills a timetable. */
    public const ROLES = ['main', 'soup', 'swallow', 'stew', 'pepper', 'breakfast'];

    public const ITEM_KINDS = ['main', 'need', 'opt'];

    /** New recipes are numbered from here, clear of the ones built into the app. */
    public const FIRST_NEW_NUMBER = 1000;

    protected $fillable = [
        'title', 'local_name', 'category', 'origin', 'region', 'minutes', 'serves_amount', 'serves_label', 'about', 'storage',
        'ingredients', 'steps', 'serve_with', 'tips', 'roles', 'items', 'status', 'video',
    ];

    /**
     * The YouTube video id in a link the admin pastes: youtu.be/ID, youtube.com/watch?v=ID, /shorts/ID, /embed/ID or the bare ID.
     */
    public static function videoId(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return null;
        }
        if (preg_match('/^[\w-]{11}$/', $link)) {
            return $link;
        }

        $pattern = '~^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/|v/))([\w-]{11})(?:[?&#/].*)?$~i';

        return preg_match($pattern, $link, $match) ? $match[1] : null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => RecipeCatalogue::forget());
        static::deleted(fn () => RecipeCatalogue::forget());
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'minutes' => 'integer',
            'ingredients' => 'array',
            'steps' => 'array',
            'serve_with' => 'array',
            'tips' => 'array',
            'roles' => 'array',
            'items' => 'array',
        ];
    }

    /**
     * The recipe in the shape the mobile app stores.
     *
     * @return array<string, mixed>
     */
    public function toAppArray(): array
    {
        return [
            'id' => $this->recipe_id,
            'n' => $this->number,
            'cat' => $this->category,
            'title' => $this->title,
            'local' => (string) $this->local_name,
            'origin' => (string) $this->origin,
            'region' => (string) $this->region,
            'time' => $this->minutes,
            'serves' => [$this->serves_amount ?: '–', $this->serves_label ?: 'Serves'],
            'ings' => $this->ingredients,
            'steps' => $this->steps,
            'about' => (string) $this->about,
            'serve' => $this->serve_with,
            'tips' => $this->tips,
            'storage' => (string) $this->storage,
            'role' => $this->roles,
            'items' => $this->items,
            'hidden' => $this->status === self::HIDDEN,
            ...($this->video ? ['video' => $this->video] : []),
            ...($this->photo ? ['photo' => url("/api/naija-kitchen/v1/photos/{$this->photo}.webp"), 'credit' => (string) $this->photo_credit] : []),
        ];
    }
}
