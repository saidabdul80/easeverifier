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

it('publishes the YEIDEP 2027 guide once, with a cover, the bank list and the ministry link', function () {
    qualityTestPost(['slug' => 'an-earlier-post']);
    $migration = require database_path('migrations/2026_12_31_000001_add_yeidep_grant_2027_blog_post.php');

    $migration->up();
    $migration->up();

    $post = BlogPost::published()->where('slug', 'yeidep-grant-2027-banks-eligibility-how-to-register')->sole();
    expect($post->featured_image)->toBe('/images/blog/covers/news-1.jpg')
        ->and(file_exists(public_path($post->featured_image)))->toBeTrue()
        ->and(substr_count($post->content, '<td><a href="https://'))->toBe(13)
        ->and(str_word_count(strip_tags($post->content)))->toBeGreaterThan(1200);

    $api = $this->getJson('/api/v1/blog/posts/'.$post->slug)->assertOk()->json('data.content');
    expect($api)->toContain('href="https://fmyd.gov.ng"');

    $migration->down();
    expect(BlogPost::where('slug', $post->slug)->exists())->toBeFalse();
});

it('publishes the Africa minimum wage and Nigeria 2027 holidays posts once', function () {
    qualityTestPost(['slug' => 'an-earlier-post']);

    foreach ([
        '2026_12_31_000002_add_africa_minimum_wage_2026_blog_post.php' => ['minimum-wage-in-africa-2026-all-54-countries-and-2027-changes', 55],
        '2026_12_31_000003_add_nigeria_public_holidays_2027_blog_post.php' => ['nigeria-public-holidays-2027-full-list-and-dates', 12],
    ] as $file => [$slug, $tableRows]) {
        $migration = require database_path('migrations/'.$file);
        $migration->up();
        $migration->up();

        $post = BlogPost::published()->where('slug', $slug)->sole();
        expect(file_exists(public_path($post->featured_image)))->toBeTrue()
            ->and(substr_count($post->content, '<tr>'))->toBe($tableRows)
            ->and(str_word_count(strip_tags($post->content)))->toBeGreaterThan(900);
        $this->get('/blog/'.$slug)->assertOk();

        $migration->down();
        expect(BlogPost::where('slug', $slug)->exists())->toBeFalse();
    }
});

it('publishes the JAMB pre-registration guides and updates the existing JAMB 2027 post reversibly', function () {
    $existing = qualityTestPost([
        'slug' => 'jamb-2027-utme-registration-dates-fees-profile-code',
        'content' => '<li>JAMB opened registration for the 2027 UTME on 7 December 2026. Reports put the end of registration at 17 January 2027, but at least one timetable site says 15 January, so plan around the earlier date.</li>'
            .'<p>Send an SMS containing your NIN to 55019 or 66019. Use a SIM.</p>',
    ]);
    $original = $existing->content;
    $migration = require database_path('migrations/2026_12_31_000004_add_jamb_2027_pre_registration_posts.php');

    $migration->up();
    $migration->up();

    expect(BlogPost::published()->whereIn('slug', [
        'jamb-2027-pre-registration-how-to-do-it-free-on-your-phone',
        'real-jamb-portal-how-to-avoid-fake-jamb-websites',
    ])->count())->toBe(2);

    $updated = $existing->fresh()->content;
    expect($updated)->toContain('15 January 2027, 6pm WAT')
        ->and($updated)->toContain('<strong>NIN 12345678901</strong>')
        ->and(substr_count($updated, '15 January 2027, 6pm WAT'))->toBe(1);

    foreach (['jamb-2027-pre-registration-how-to-do-it-free-on-your-phone', 'real-jamb-portal-how-to-avoid-fake-jamb-websites'] as $slug) {
        $this->get('/blog/'.$slug)->assertOk();
    }

    $migration->down();
    expect($existing->fresh()->content)->toBe($original)
        ->and(BlogPost::where('slug', 'like', '%jamb-2027-pre-registration%')->exists())->toBeFalse();
});

it('publishes the JAMB e-PIN and syllabus posts once', function () {
    qualityTestPost(['slug' => 'an-earlier-post']);
    $migration = require database_path('migrations/2026_12_31_000005_add_jamb_2027_epin_and_syllabus_posts.php');

    $migration->up();
    $migration->up();

    foreach (['jamb-2027-epin-form-price-how-to-buy-and-retrieve', 'jamb-2027-syllabus-and-brochure-official-download'] as $slug) {
        $post = BlogPost::published()->where('slug', $slug)->sole();
        expect(file_exists(public_path($post->featured_image)))->toBeTrue()
            ->and(str_word_count(strip_tags($post->content)))->toBeGreaterThan(700);
        $this->get('/blog/'.$slug)->assertOk();
    }

    $migration->down();
    expect(BlogPost::where('slug', 'like', 'jamb-2027-%')->exists())->toBeFalse();
});

it('publishes the O\'level portal screening post once with real API endpoints and working links', function () {
    qualityTestPost(['slug' => 'an-earlier-post']);
    $migration = require database_path('migrations/2026_12_31_000006_add_olevel_portal_screening_blog_post.php');

    $migration->up();
    $migration->up();

    $post = BlogPost::published()->where('slug', 'verify-olevel-results-on-school-portal-during-admission-screening')->sole();
    expect(file_exists(public_path($post->featured_image)))->toBeTrue()
        ->and(str_word_count(strip_tags($post->content)))->toBeGreaterThan(1200)
        ->and($post->content)->toContain('/api/v1/results/waec/fetch');

    $routes = collect(app('router')->getRoutes())->map(fn ($r) => $r->uri())->all();
    foreach (['waec', 'neco', 'nabteb', 'nbais'] as $board) {
        expect($routes)->toContain("api/v1/results/{$board}/fetch", "api/v1/results/{$board}/form");
    }

    $this->get('/blog/'.$post->slug)->assertOk();

    $migration->down();
    expect(BlogPost::where('slug', $post->slug)->exists())->toBeFalse();
});
