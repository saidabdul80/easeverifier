<?php

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeBlogPost(array $attributes = []): BlogPost
{
    $author = User::where('name', 'Ease Team')->first() ?? User::factory()->create(['name' => 'Ease Team']);

    return BlogPost::create(array_merge([
        'author_id' => $author->id,
        'title' => 'Post '.uniqid(),
        'slug' => 'post-'.uniqid(),
        'excerpt' => 'Short summary',
        'content' => '<p>Full body content</p>',
        'category' => 'Guides',
        'tags' => ['nin'],
        'status' => 'published',
        'published_at' => now()->subDay(),
        'views' => 0,
    ], $attributes));
}

it('lists only published posts without auth, newest first', function () {
    $older = makeBlogPost(['published_at' => now()->subDays(5)]);
    $newer = makeBlogPost(['published_at' => now()->subDay()]);
    makeBlogPost(['status' => 'draft']);
    makeBlogPost(['published_at' => now()->addDay()]);

    $response = $this->getJson('/api/v1/blog/posts')
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=300, public')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.slug', $newer->slug)
        ->assertJsonPath('data.1.slug', $older->slug)
        ->assertJsonPath('data.0.author.name', 'AshLab Tech Editorial Team')
        ->assertJsonPath('meta.total', 2);

    expect($response->json('data.0'))->not->toHaveKey('content');
});

it('filters by category, tag and search and caps per_page', function () {
    makeBlogPost(['title' => 'BVN checks explained', 'category' => 'Education', 'tags' => ['bvn']]);
    makeBlogPost(['title' => 'NIN guide', 'category' => 'Guides', 'tags' => ['nin']]);

    $this->getJson('/api/v1/blog/posts?category=Education')->assertJsonCount(1, 'data')->assertJsonPath('data.0.category', 'Education');
    $this->getJson('/api/v1/blog/posts?tag=nin')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'NIN guide');
    $this->getJson('/api/v1/blog/posts?search=BVN')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/blog/posts?per_page=500')->assertStatus(422);
});

it('sorts by popularity', function () {
    makeBlogPost(['slug' => 'quiet', 'views' => 3]);
    makeBlogPost(['slug' => 'busy', 'views' => 90]);

    $this->getJson('/api/v1/blog/posts?sort=popular')->assertJsonPath('data.0.slug', 'busy');
});

it('shows a published post with full content and does not count a view', function () {
    $post = makeBlogPost(['slug' => 'how-to-verify', 'views' => 7]);

    $this->getJson('/api/v1/blog/posts/how-to-verify')
        ->assertOk()
        ->assertJsonPath('data.slug', 'how-to-verify')
        ->assertJsonPath('data.content', fn (string $content) => str_starts_with($content, '<p>Full body content</p>') && str_contains($content, 'data-blog-notice'))
        ->assertJsonPath('data.url', route('blog.show', 'how-to-verify'));

    expect($post->fresh()->views)->toBe(7);
});

it('returns 404 for drafts, scheduled and unknown posts', function () {
    makeBlogPost(['slug' => 'draft-post', 'status' => 'draft']);
    makeBlogPost(['slug' => 'future-post', 'published_at' => now()->addWeek()]);

    $this->getJson('/api/v1/blog/posts/draft-post')->assertNotFound();
    $this->getJson('/api/v1/blog/posts/future-post')->assertNotFound();
    $this->getJson('/api/v1/blog/posts/nope')->assertNotFound();
});

it('lists categories with published post counts', function () {
    makeBlogPost(['category' => 'Security']);
    makeBlogPost(['category' => 'Security']);
    makeBlogPost(['category' => 'Security', 'status' => 'draft']);

    $data = collect($this->getJson('/api/v1/blog/categories')->assertOk()->json('data'))->keyBy('name');

    expect($data['Security']['posts'])->toBe(2)
        ->and($data['News']['posts'])->toBe(0);
});

it('returns stored relative cover paths as full URLs', function () {
    makeBlogPost(['slug' => 'with-cover', 'featured_image' => '/images/blog/covers/guides-1.jpg']);
    makeBlogPost(['slug' => 'external-cover', 'featured_image' => 'https://cdn.example.com/a.jpg']);

    $this->getJson('/api/v1/blog/posts/with-cover')->assertJsonPath('data.featured_image', url('/images/blog/covers/guides-1.jpg'));
    $this->getJson('/api/v1/blog/posts/external-cover')->assertJsonPath('data.featured_image', 'https://cdn.example.com/a.jpg');
});

it('fills missing featured images with a category cover and leaves existing ones', function () {
    $empty = makeBlogPost(['category' => 'Security', 'featured_image' => null]);
    $blank = makeBlogPost(['category' => 'Unknown', 'featured_image' => '']);
    $kept = makeBlogPost(['featured_image' => 'https://cdn.example.com/a.jpg']);

    $migration = require database_path('migrations/2026_12_27_000001_add_cover_images_to_blog_posts.php');
    $migration->up();

    expect($empty->fresh()->featured_image)->toBe('/images/blog/covers/security-'.(($empty->id % 3) + 1).'.jpg')
        ->and($blank->fresh()->featured_image)->toStartWith('/images/blog/covers/guides-')
        ->and($kept->fresh()->featured_image)->toBe('https://cdn.example.com/a.jpg')
        ->and(public_path(ltrim($empty->fresh()->featured_image, '/')))->toBeFile();

    $migration->down();

    expect($empty->fresh()->featured_image)->toBeNull()
        ->and($kept->fresh()->featured_image)->toBe('https://cdn.example.com/a.jpg');
});

it('publishes the December 2026 trending posts once, with covers and existing images', function () {
    User::factory()->create();
    $migration = require database_path('migrations/2026_12_27_000002_add_trending_blog_posts_december_2026.php');

    $migration->up();
    $migration->up(); // re-running must not duplicate

    $posts = BlogPost::all();
    expect($posts)->toHaveCount(50)
        ->and($posts->pluck('slug')->unique())->toHaveCount(50)
        ->and($posts->where('status', 'published'))->toHaveCount(50)
        ->and($posts->every(fn ($p) => $p->published_at->lte(now()) && in_array($p->category, BlogPost::getCategories(), true)))->toBeTrue();

    foreach ($posts as $post) {
        expect(public_path(ltrim($post->featured_image, '/')))->toBeFile();
        preg_match_all('#src="(/images/[^"]+)"#', $post->content, $m);
        foreach ($m[1] as $src) {
            expect(public_path(ltrim($src, '/')))->toBeFile();
        }
    }

    $this->getJson('/api/v1/blog/posts?per_page=50')->assertOk()->assertJsonPath('meta.total', 50);

    $migration->down();
    expect(BlogPost::count())->toBe(0);
});
