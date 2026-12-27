<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Permanent (301) redirect from a retired blog slug to the post that replaced it.
 */
class BlogPostRedirect extends Model
{
    protected $fillable = ['from_slug', 'to_slug'];

    public static function targetFor(string $slug): ?string
    {
        return static::where('from_slug', $slug)->value('to_slug');
    }

    public static function isRedirected(string $slug): bool
    {
        return static::where('from_slug', $slug)->exists();
    }
}
