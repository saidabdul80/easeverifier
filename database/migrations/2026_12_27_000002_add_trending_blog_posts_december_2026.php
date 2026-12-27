<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the December 2026 batch of original blog posts on trending NIN, BVN,
 * CAC, exam-result and KYC topics. Post bodies live in database/data/blog_posts/2026_12_*.php.
 * Posts whose slug already exists are skipped, so the migration is safe to re-run.
 */
return new class extends Migration
{
    private const COVER_DIR = '/images/blog/covers/';

    private const COVER_CATEGORIES = ['guides', 'security', 'news', 'updates', 'education', 'compliance', 'technical'];

    public function up(): void
    {
        $authorId = $this->authorId();

        if ($authorId === null) {
            return; // no users yet (fresh install): nothing to attribute the posts to
        }

        foreach ($this->posts() as $post) {
            if (DB::table('blog_posts')->where('slug', $post['slug'])->exists()) {
                continue;
            }

            $now = now();
            $id = DB::table('blog_posts')->insertGetId([
                'author_id' => $authorId,
                'title' => $post['title'],
                'slug' => $post['slug'],
                'excerpt' => $post['excerpt'],
                'content' => trim($post['content']),
                'category' => $post['category'],
                'tags' => json_encode(array_values($post['tags'])),
                'status' => 'published',
                'published_at' => min(now(), \Illuminate\Support\Carbon::parse($post['published_at'])), // never in the future, so posts go live as soon as this runs
                'meta_title' => $post['meta_title'],
                'meta_description' => $post['meta_description'],
                'views' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('blog_posts')->where('id', $id)->update(['featured_image' => $this->cover($post['category'], $id)]);
        }
    }

    public function down(): void
    {
        DB::table('blog_posts')->whereIn('slug', array_column($this->posts(), 'slug'))->delete();
    }

    /** @return array<int, array<string, mixed>> */
    private function posts(): array
    {
        $files = glob(database_path('data/blog_posts/2026_12_*.php')) ?: [];
        sort($files);

        return array_merge([], ...array_map(fn (string $file) => require $file, $files));
    }

    private function authorId(): ?int
    {
        $id = DB::table('blog_posts')->orderByDesc('published_at')->value('author_id')
            ?? DB::table('users')
                ->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', 'admin')
                ->value('users.id')
            ?? DB::table('users')->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }

    private function cover(string $category, int $id): string
    {
        $category = strtolower(trim($category));
        $category = in_array($category, self::COVER_CATEGORIES, true) ? $category : 'guides';

        return self::COVER_DIR.$category.'-'.(($id % 3) + 1).'.jpg';
    }
};
