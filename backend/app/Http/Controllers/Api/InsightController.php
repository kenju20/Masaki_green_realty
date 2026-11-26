<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Published Insights articles for the website (B13a; read by the React pages in F26). */
class InsightController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $posts = BlogPost::public()->with('category', 'tags')
            ->when($request->query('category'), fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->query('tag'), fn ($q, $slug) => $q->whereHas('tags', fn ($t) => $t->where('slug', $slug)))
            ->orderByDesc('published_at')->paginate(min(max((int) $request->query('per_page', 12), 1), 50));

        return response()->json([
            'data' => $posts->getCollection()->map(fn (BlogPost $p) => $p->publicData())->values(),
            'meta' => ['total' => $posts->total(), 'page' => $posts->currentPage(), 'pages' => $posts->lastPage()],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $post = BlogPost::public()->with('category', 'tags')->where('slug', $slug)->first();
        abort_unless($post, 404, 'Article not found.');

        return response()->json(['article' => $post->publicData(full: true)]);
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => BlogCategory::where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'count' => $c->posts()->public()->count()])]);
    }
}
