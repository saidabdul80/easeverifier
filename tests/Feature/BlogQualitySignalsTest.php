<?php

use App\Models\BlogPost;
use App\Models\User;
use App\Support\BlogPostNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function qualityTestPost(array $attributes = []): BlogPost
{
    $author = User::first() ?? User::factory()->create(['name' => 'Admin User']);

    return BlogPost::create(array_merge([
        'author_id' => $author->id,
        'title' => 'How to check your NIN',
        'slug' => 'how-to-check-your-nin',
        'excerpt' => 'Summary',
        'content' => '<p>Dial the NIMC code. Your BVN is separate.</p>',
        'category' => 'Guides',
        'tags' => ['NIN'],
        'status' => 'published',
        'published_at' => now()->subDay(),
        'meta_description' => 'Check your NIN quickly.',
    ], $attributes));
}

beforeEach(function () {
    $this->withoutVite();
    config([
        'inertia.ssr.enabled' => false,
        'app.url' => 'https://verify.ashlabtech.ng',
        'blog.canonical_url' => 'https://ashlabtech.ng/blog/{slug}/',
        'blog.canonical_index_url' => 'https://ashlabtech.ng/blog/',
    ]);
});

it('server-renders one canonical, the team byline and structured data on a post page', function () {
    qualityTestPost();

    $html = $this->get('/blog/how-to-check-your-nin')->assertOk()->getContent();

    expect(substr_count($html, 'rel="canonical"'))->toBe(1)
        ->and($html)->toContain('<link rel="canonical" href="https://ashlabtech.ng/blog/how-to-check-your-nin/">')
        ->and($html)->toContain('"author":{"@type":"Organization","name":"AshLab Tech Editorial Team"')
        ->and($html)->not->toContain('"name":"Admin User"')
        ->and($html)->toContain('<meta name="description" content="Check your NIN quickly.">');
});

it('gives API consumers the canonical URL, the team byline and the disclaimer', function () {
    qualityTestPost();

    $post = $this->getJson('/api/v1/blog/posts/how-to-check-your-nin')->assertOk()->json('data');

    expect($post['canonical_url'])->toBe('https://ashlabtech.ng/blog/how-to-check-your-nin/')
        ->and($post['author']['name'])->toBe('AshLab Tech Editorial Team')
        ->and($post['author']['type'])->toBe('Organization')
        ->and($post['content'])->toContain('not affiliated with')
        ->and($post['content'])->toContain('href="https://nimc.gov.ng"')
        ->and($post['content'])->toContain('href="https://nibss-plc.com.ng"')
        ->and($post['content'])->not->toContain('https://www.cac.gov.ng');
});

it('adds the notice only once and never stores it', function () {
    $post = qualityTestPost();

    $once = BlogPostNotice::apply($post);
    expect(BlogPostNotice::appendTo($once))->toBe($once)
        ->and($post->fresh()->content)->not->toContain('data-blog-notice');

    $this->get('/blog/how-to-check-your-nin')->assertOk();
    expect($post->fresh()->content)->toBe('<p>Dial the NIMC code. Your BVN is separate.</p>');
});

it('leaves blog posts out of this sitemap while they are canonical on another domain', function () {
    qualityTestPost();

    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/blog/how-to-check-your-nin');

    config(['blog.canonical_index_url' => 'https://verify.ashlabtech.ng/blog', 'blog.canonical_url' => 'https://verify.ashlabtech.ng/blog/{slug}']);
    $this->get('/sitemap.xml')->assertOk()->assertSee('https://verify.ashlabtech.ng/blog/how-to-check-your-nin', false);
});

it('serves the editorial policy page', function () {
    $this->get('/editorial-policy')->assertOk()->assertSee('Editorial Policy | EaseVerifier Blog', false);
});

it('archives the two off-topic posts', function () {
    qualityTestPost(['slug' => 'how-to-stop-autoplay-on-youtube', 'title' => 'Autoplay']);
    qualityTestPost(['slug' => 'iphone-17-pro-max-from-apple-everything-you-need-to-know', 'title' => 'iPhone']);

    $migration = require database_path('migrations/2026_12_27_000005_archive_off_topic_blog_posts.php');
    $migration->up();

    expect(BlogPost::published()->count())->toBe(0);
    $this->get('/blog/how-to-stop-autoplay-on-youtube')->assertNotFound();

    $migration->down();
    expect(BlogPost::published()->count())->toBe(2);
});
