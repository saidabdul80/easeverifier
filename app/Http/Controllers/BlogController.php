<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\BlogPostRedirect;
use Inertia\Inertia;

class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::with('author:id,name')
            ->published()
            ->latest()
            ->paginate(9);

        $hottestPosts = BlogPost::with('author:id,name')
            ->published()
            ->orderByDesc('views')
            ->limit(4)
            ->get();

        $categories = BlogPost::getCategories();

        return Inertia::render('Blog', [
            'posts' => $posts,
            'hottestPosts' => $hottestPosts,
            'categories' => $categories,
        ]);
    }

    public function show(string $slug)
    {
        $post = BlogPost::where('slug', $slug)->where('status', 'published')->first();

        if (! $post) {
            // Retired posts were merged into longer guides: send readers and search engines there.
            $target = BlogPostRedirect::targetFor($slug);

            abort_if($target === null, 404);

            return redirect()->route('blog.show', $target, 301);
        }

        $post->incrementViews();
        $post->load('author:id,name');

        $relatedPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->where('category', $post->category)
            ->latest()
            ->limit(3)
            ->get();

        return Inertia::render('BlogPost', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
