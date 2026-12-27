<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Archives posts that are outside the blog's subject (identity, banking KYC,
 * business registration, exam results). They are short and off-topic, which
 * reads as filler to quality reviewers. Archived posts return 404.
 */
return new class extends Migration
{
    private const SLUGS = [
        'how-to-stop-autoplay-on-youtube',
        'iphone-17-pro-max-from-apple-everything-you-need-to-know',
    ];

    public function up(): void
    {
        DB::table('blog_posts')
            ->whereIn('slug', self::SLUGS)
            ->where('status', 'published')
            ->update(['status' => 'archived', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('blog_posts')
            ->whereIn('slug', self::SLUGS)
            ->where('status', 'archived')
            ->update(['status' => 'published', 'updated_at' => now()]);
    }
};
