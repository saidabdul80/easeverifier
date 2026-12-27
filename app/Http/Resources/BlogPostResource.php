<?php

namespace App\Http\Resources;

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
            'content' => $this->when($this->withContent, $this->content),
            'featured_image' => $this->featured_image ? url($this->featured_image) : null,
            'category' => $this->category,
            'tags' => $this->tags ?? [],
            'author' => $this->whenLoaded('author', fn () => ['name' => $this->author?->name]),
            'reading_time_minutes' => $this->reading_time,
            'views' => $this->views,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'url' => route('blog.show', $this->slug),
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
