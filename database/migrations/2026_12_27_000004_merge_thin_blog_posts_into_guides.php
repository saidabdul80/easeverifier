<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Replaces ~40 short, overlapping blog posts with a few complete guides (thin content hurts
 * AdSense approval). Each old post is archived, not deleted, and its slug 301-redirects to the
 * guide that replaced it. Guide bodies live in database/data/blog_posts/pillars/.
 */
return new class extends Migration
{
    private const COVER_DIR = '/images/blog/covers/';

    private const COVER_CATEGORIES = ['guides', 'security', 'news', 'updates', 'education', 'compliance', 'technical'];

    /** Old posts whose topic is already covered by one of the December 2026 posts. */
    private const EXTRA_REDIRECTS = [
        'bvn-registrations-reach-68-6-million-in-q1-2026' => 'bvn-enrolment-passes-70-million-what-the-2026-numbers-tell-us',
    ];

    public function up(): void
    {
        $authorId = DB::table('blog_posts')->orderByDesc('published_at')->value('author_id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($authorId === null) {
            return;
        }

        foreach ($this->guides() as $guide) {
            if (! DB::table('blog_posts')->where('slug', $guide['slug'])->exists()) {
                $views = (int) DB::table('blog_posts')->whereIn('slug', $guide['replaces'])->max('views');
                $now = now();

                $id = DB::table('blog_posts')->insertGetId([
                    'author_id' => $authorId,
                    'title' => $guide['title'],
                    'slug' => $guide['slug'],
                    'excerpt' => $guide['excerpt'],
                    'content' => trim($guide['content']),
                    'category' => $guide['category'],
                    'tags' => json_encode(array_values($guide['tags'])),
                    'status' => 'published',
                    'published_at' => min(now(), \Illuminate\Support\Carbon::parse($guide['published_at'])), // never scheduled: retired slugs redirect here
                    'meta_title' => $guide['meta_title'],
                    'meta_description' => $guide['meta_description'],
                    'views' => $views,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('blog_posts')->where('id', $id)->update(['featured_image' => $this->cover($guide['category'], $id)]);
            }

            $this->retire($guide['replaces'], $guide['slug']);
        }

        $section = $this->enrolmentSection();

        if ($section !== null && DB::table('blog_posts')->where('slug', $section['target_slug'])->exists()) {
            $content = (string) DB::table('blog_posts')->where('slug', $section['target_slug'])->value('content');

            if (! str_contains($content, trim(strtok($section['section'], "\n")))) {
                DB::table('blog_posts')->where('slug', $section['target_slug'])->update([
                    'content' => $this->appendSection($content, trim($section['section']), trim($section['sources'])),
                    'updated_at' => now(),
                ]);
            }

            $this->retire($section['replaces'], $section['target_slug']);
        }

        foreach (self::EXTRA_REDIRECTS as $from => $to) {
            if (DB::table('blog_posts')->where('slug', $to)->exists()) {
                $this->retire([$from], $to);
            }
        }

        $this->repointInternalLinks();
    }

    public function down(): void
    {
        $retired = DB::table('blog_post_redirects')->pluck('from_slug')->all();

        DB::table('blog_posts')->whereIn('slug', $retired)->where('status', 'archived')->update(['status' => 'published']);
        DB::table('blog_post_redirects')->whereIn('from_slug', $retired)->delete();
        DB::table('blog_posts')->whereIn('slug', array_column($this->guides(), 'slug'))->delete();
    }

    /** Archive old posts and point their slugs at the replacement. */
    private function retire(array $slugs, string $target): void
    {
        foreach ($slugs as $slug) {
            if ($slug === $target) {
                continue;
            }

            DB::table('blog_posts')->where('slug', $slug)->update(['status' => 'archived', 'updated_at' => now()]);
            DB::table('blog_post_redirects')->updateOrInsert(
                ['from_slug' => $slug],
                ['to_slug' => $target, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    /** Make live posts link straight to the replacement instead of through a redirect. */
    private function repointInternalLinks(): void
    {
        $redirects = DB::table('blog_post_redirects')->pluck('to_slug', 'from_slug');

        DB::table('blog_posts')->where('status', 'published')->select(['id', 'content'])->orderBy('id')
            ->chunkById(100, function ($posts) use ($redirects) {
                foreach ($posts as $post) {
                    $content = preg_replace_callback(
                        '#href="(?:https?://[^"/]+)?/blog/([A-Za-z0-9\-]+)"#',
                        fn ($m) => isset($redirects[$m[1]]) ? 'href="/blog/'.$redirects[$m[1]].'"' : $m[0],
                        (string) $post->content,
                    );

                    if ($content !== $post->content) {
                        DB::table('blog_posts')->where('id', $post->id)->update(['content' => $content]);
                    }
                }
            });
    }

    private function appendSection(string $content, string $section, string $sources): string
    {
        $marker = '<h2>Sources</h2>';
        $pos = strrpos($content, $marker);

        if ($pos === false) {
            return $content."\n\n".$section;
        }

        $before = rtrim(substr($content, 0, $pos))."\n\n".$section."\n\n";
        $after = substr($content, $pos);

        return $before.preg_replace('#</ul>(?![\s\S]*</ul>)#', $sources."\n</ul>", $after, 1);
    }

    /** @return array<int, array<string, mixed>> */
    private function guides(): array
    {
        $files = glob(database_path('data/blog_posts/pillars/p*.php')) ?: [];
        sort($files);

        return array_map(fn (string $file) => require $file, $files);
    }

    private function enrolmentSection(): ?array
    {
        $file = database_path('data/blog_posts/pillars/x_enrolment_section.php');

        return is_file($file) ? require $file : null;
    }

    private function cover(string $category, int $id): string
    {
        $category = strtolower(trim($category));
        $category = in_array($category, self::COVER_CATEGORIES, true) ? $category : 'guides';

        return self::COVER_DIR.$category.'-'.(($id % 3) + 1).'.jpg';
    }
};
