<?php

namespace App\Support;

use App\Models\BlogPost;
use Illuminate\Support\Str;

/**
 * Canonical address, public byline and structured data for blog pages.
 */
class BlogMeta
{
    public static function canonicalUrl(string $slug): string
    {
        return str_replace('{slug}', $slug, (string) self::config('canonical_url'));
    }

    public static function canonicalIndexUrl(): string
    {
        return (string) self::config('canonical_index_url');
    }

    /** Reads config/blog.php, also when a config cache from before this file existed is still in place. */
    private static function config(string $key): mixed
    {
        static $fallback;

        return config("blog.$key") ?? ($fallback ??= require config_path('blog.php'))[$key];
    }

    /** True when posts are canonical on another domain, so this site should not list them in its sitemap. */
    public static function canonicalElsewhere(): bool
    {
        $canonicalHost = parse_url(self::canonicalIndexUrl(), PHP_URL_HOST);

        return $canonicalHost !== null && $canonicalHost !== parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    /** @return array{name: string, type: string, bio: string, url: string} */
    public static function byline(): array
    {
        return self::config('byline');
    }

    /** Server-rendered head tags for a single post (crawlers get them without running JavaScript). */
    public static function forPost(BlogPost $post): array
    {
        $byline = self::byline();
        $canonical = self::canonicalUrl($post->slug);
        $description = $post->meta_description ?: Str::limit(strip_tags((string) $post->excerpt), 160);
        $image = $post->featured_image ? url($post->featured_image) : null;

        return [
            'title' => ($post->meta_title ?: $post->title).' | EaseVerifier Blog',
            'description' => $description,
            'canonical' => $canonical,
            'og_type' => 'article',
            'image' => $image,
            'schema' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $post->title,
                'description' => $description,
                'image' => $image,
                'mainEntityOfPage' => $canonical,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => ($post->updated_at && $post->published_at && $post->updated_at->lt($post->published_at)
                    ? $post->published_at : $post->updated_at)?->toIso8601String(),
                'author' => ['@type' => $byline['type'], 'name' => $byline['name'], 'url' => $byline['url']],
                'publisher' => ['@type' => 'Organization', 'name' => 'AshLab Technologies', 'url' => 'https://ashlabtech.ng'],
            ]),
        ];
    }

    public static function forIndex(): array
    {
        return [
            'title' => 'Blog - Identity Verification News & Insights | EaseVerifier',
            'description' => 'Guides and news on NIN, BVN, CAC, exam results, KYC and data protection in Nigeria, from the AshLab Tech Editorial Team.',
            'canonical' => self::canonicalIndexUrl(),
            'og_type' => 'website',
            'image' => null,
            'schema' => null,
        ];
    }
}
