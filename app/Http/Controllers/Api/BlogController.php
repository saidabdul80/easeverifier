<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlogPostResource;
use App\Models\BlogPost;
use App\Models\BlogPostRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Open, read-only blog API for third parties. Only published posts are exposed.
 */
class BlogController extends Controller
{
    private const CACHE_HEADER = 'public, max-age=300';

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:50'],
            'tag' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:latest,popular'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = BlogPost::query()
            ->with('author:id,name')
            ->published()
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when($filters['tag'] ?? null, fn ($q, $tag) => $q->whereJsonContains('tags', $tag))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('excerpt', 'like', $term));
            });

        ($filters['sort'] ?? 'latest') === 'popular'
            ? $query->orderByDesc('views')->orderByDesc('published_at')
            : $query->orderByDesc('published_at');

        $posts = $query->paginate((int) ($filters['per_page'] ?? 10))->withQueryString();

        return BlogPostResource::collection($posts)
            ->response()
            ->header('Cache-Control', self::CACHE_HEADER);
    }

    public function show(string $slug): JsonResponse|RedirectResponse
    {
        $post = BlogPost::query()
            ->with('author:id,name')
            ->published()
            ->where('slug', $slug)
            ->first();

        if (! $post) {
            $target = BlogPostRedirect::targetFor($slug);

            return $target === null
                ? response()->json(['message' => 'Blog post not found.'], 404)
                : redirect()->to(url('/api/v1/blog/posts/'.$target), 301);
        }

        return (new BlogPostResource($post))
            ->withContent()
            ->response()
            ->header('Cache-Control', self::CACHE_HEADER);
    }

    public function categories(): JsonResponse
    {
        $counts = BlogPost::query()
            ->published()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $data = collect(BlogPost::getCategories())
            ->map(fn (string $name) => ['name' => $name, 'posts' => (int) ($counts[$name] ?? 0)])
            ->values();

        return response()->json(['data' => $data])->header('Cache-Control', self::CACHE_HEADER);
    }
}
