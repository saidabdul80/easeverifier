<?php

namespace App\Http\Resources;

use App\Support\BlogMeta;
use App\Support\BlogPostNotice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shape of a blog post for third-party consumers.
 *
 * @mixin \App\Models\BlogPost
 */
class BlogPostResource extends JsonResource
{
    /** Full HTML content is only included on the single-post endpoint. */
    protected bool $withContent = false;

    public function withContent(): static
    {
        $this->withContent = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            // Includes the official-websites list and the non-affiliation disclaimer.
            'content' => $this->when($this->withContent, fn () => BlogPostNotice::apply($this->resource)),
            'featured_image' => $this->featured_image ? url($this->featured_image) : null,
            'category' => $this->category,
            'tags' => $this->tags ?? [],
            'author' => [
                'name' => BlogMeta::byline()['name'],
                'type' => BlogMeta::byline()['type'],
                'bio' => BlogMeta::byline()['bio'],
                'url' => BlogMeta::byline()['url'],
            ],
            'reading_time_minutes' => $this->reading_time,
            'views' => $this->views,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'url' => route('blog.show', $this->slug),
            // The one address search engines should index; use it as the page's rel=canonical.
            'canonical_url' => BlogMeta::canonicalUrl($this->slug),
            'published_at' => $this->published_at?->toIso8601String(),
            // Never earlier than published_at (posts written ahead and scheduled).
            'updated_at' => ($this->updated_at && $this->published_at && $this->updated_at->lt($this->published_at)
                ? $this->published_at : $this->updated_at)?->toIso8601String(),
        ];
    }
}
