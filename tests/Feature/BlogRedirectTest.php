<?php

use App\Models\BlogPost;
use App\Models\BlogPostRedirect;
use App\Models\User;
use Database\Seeders\BlogPostSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function redirectTestPost(array $attributes = []): BlogPost
{
    $author = User::first() ?? User::factory()->create();

    return BlogPost::create(array_merge([
        'author_id' => $author->id,
        'title' => 'Guide',
        'slug' => 'full-guide',
        'excerpt' => 'Summary',
        'content' => '<p>Body</p>',
        'category' => 'Guides',
        'tags' => ['NIN'],
        'status' => 'published',
        'published_at' => now()->subDay(),
    ], $attributes));
}

it('301-redirects a retired blog slug to its replacement guide', function () {
    redirectTestPost();
    redirectTestPost(['slug' => 'old-short-post', 'status' => 'archived']);
    BlogPostRedirect::create(['from_slug' => 'old-short-post', 'to_slug' => 'full-guide']);

    $this->get('/blog/old-short-post')->assertStatus(301)->assertRedirect('/blog/full-guide');
    $this->getJson('/api/v1/blog/posts/old-short-post')->assertStatus(301)->assertRedirect(url('/api/v1/blog/posts/full-guide'));
});

it('still returns 404 for unknown, draft and archived posts without a redirect', function () {
    redirectTestPost(['slug' => 'a-draft', 'status' => 'draft']);
    redirectTestPost(['slug' => 'an-archive', 'status' => 'archived']);

    $this->get('/blog/does-not-exist')->assertNotFound();
    $this->get('/blog/a-draft')->assertNotFound();
    $this->get('/blog/an-archive')->assertNotFound();
});

it('keeps archived posts out of the public API listing', function () {
    redirectTestPost();
    redirectTestPost(['slug' => 'old-short-post', 'status' => 'archived']);

    $this->getJson('/api/v1/blog/posts')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'full-guide');
});

it('does not let the blog seeder republish a retired post', function () {
    User::factory()->create()->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']));
    $retired = 'how-to-know-your-nin-number';
    BlogPostRedirect::create(['from_slug' => $retired, 'to_slug' => 'full-guide']);

    $this->seed(BlogPostSeeder::class);

    expect(BlogPost::where('slug', $retired)->exists())->toBeFalse();
});

it('merges the thin posts into the guides, archives them and redirects every old slug', function () {
    $guides = array_map(fn ($f) => require $f, glob(database_path('data/blog_posts/pillars/p*.php')));
    $section = require database_path('data/blog_posts/pillars/x_enrolment_section.php');
    $oldSlugs = array_merge(array_merge(...array_column($guides, 'replaces')), $section['replaces'], ['bvn-registrations-reach-68-6-million-in-q1-2026']);

    foreach ($oldSlugs as $i => $slug) {
        redirectTestPost(['slug' => $slug, 'views' => 100 + $i, 'content' => '<p>Short. See <a href="/blog/'.$oldSlugs[0].'">this</a>.</p>']);
    }
    (require database_path('migrations/2026_12_27_000002_add_trending_blog_posts_december_2026.php'))->up();
    $merge = require database_path('migrations/2026_12_27_000004_merge_thin_blog_posts_into_guides.php');

    $this->travelTo(now()->setDate(2026, 12, 27)->setTime(5, 0)); // before the guides' nominal 07:00 publish time
    $merge->up();
    $merge->up(); // safe to re-run

    expect(BlogPost::whereIn('slug', $oldSlugs)->where('status', 'published')->count())->toBe(0)
        ->and(BlogPostRedirect::whereIn('from_slug', $oldSlugs)->count())->toBe(count($oldSlugs));

    foreach ($guides as $guide) {
        $post = BlogPost::where('slug', $guide['slug'])->sole();
        expect($post->status)->toBe('published')->and($post->featured_image)->not->toBeNull();
        foreach ($guide['replaces'] as $old) {
            $this->get('/blog/'.$old)->assertRedirect('/blog/'.$guide['slug']);
        }
        expect(BlogPost::published()->where('slug', $guide['slug'])->exists())->toBeTrue(); // redirect target is live
    }

    $target = BlogPost::where('slug', $section['target_slug'])->sole();
    expect(substr_count($target->content, '<h2>How the 2026 enrolment push reached more people</h2>'))->toBe(1)
        ->and(strpos($target->content, 'enrolment push'))->toBeLessThan(strrpos($target->content, '<h2>Sources</h2>'));

    // No live post still links to a retired slug.
    foreach (BlogPost::published()->get() as $post) {
        preg_match_all('#href="/blog/([A-Za-z0-9\-]+)"#', $post->content, $m);
        expect(array_intersect($m[1], $oldSlugs))->toBe([]);
    }

    $merge->down();
    expect(BlogPost::whereIn('slug', $oldSlugs)->where('status', 'published')->count())->toBe(count($oldSlugs))
        ->and(BlogPostRedirect::count())->toBe(0);
});
