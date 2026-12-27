<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives every blog post without a featured image one of the built-in covers in
 * public/images/blog/covers (3 variants per category, picked by post id).
 * Posts that already have an image are left alone.
 */
return new class extends Migration
{
    private const DIR = '/images/blog/covers/';

    private const CATEGORIES = ['guides', 'security', 'news', 'updates', 'education', 'compliance', 'technical'];

    public function up(): void
    {
        DB::table('blog_posts')
            ->where(fn ($q) => $q->whereNull('featured_image')->orWhere('featured_image', ''))
            ->select(['id', 'category'])
            ->chunkById(200, function ($posts) {
                foreach ($posts as $post) {
                    $category = strtolower(trim((string) $post->category));
                    $category = in_array($category, self::CATEGORIES, true) ? $category : 'guides';

                    DB::table('blog_posts')->where('id', $post->id)->update([
                        'featured_image' => self::DIR.$category.'-'.(($post->id % 3) + 1).'.jpg',
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('blog_posts')
            ->where('featured_image', 'like', self::DIR.'%')
            ->update(['featured_image' => null]);
    }
};
