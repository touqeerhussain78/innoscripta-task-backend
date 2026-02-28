<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ArticleFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ArticleController
 *
 * SRP  — Only handles HTTP request/response; delegates all filtering to ArticleFilterService.
 * DIP  — Depends on ArticleFilterService abstraction injected via constructor.
 * KISS — Each method is short, readable, single-purpose.
 */
class ArticleController extends Controller
{
    public function __construct(
        private readonly ArticleFilterService $filterService
    ) {}

    /**
     * GET /api/articles
     *
     * Supports: q, source, provider, category, author,
     *           from, to, per_page, sort, order
     */
    public function index(Request $request): JsonResponse
    {
        $this->validateFilters($request);

        $articles = $this->filterService->filter($request);

        return response()->json($articles);
    }

    /**
     * GET /api/articles/{id}
     */
    public function show(int $id): JsonResponse
    {
        $article = Article::with('source')->findOrFail($id);

        return response()->json(['data' => $article]);
    }

    /**
     * GET /api/articles/categories
     */
    public function categories(): JsonResponse
    {
        $categories = Article::query()
            ->select('category')
            ->distinct()
            ->whereNotNull('category')
            ->orderBy('category')
            ->pluck('category');

        return response()->json(['data' => $categories]);
    }

    /**
     * GET /api/articles/authors
     */
    public function authors(): JsonResponse
    {
        $authors = Article::query()
            ->select('author')
            ->distinct()
            ->whereNotNull('author')
            ->where('author', '!=', '')
            ->orderBy('author')
            ->pluck('author');

        return response()->json(['data' => $authors]);
    }

    /**
     * GET /api/articles/personalized  [auth:sanctum]
     *
     * Merges explicit request filters with the user's saved preferences.
     */
    public function personalized(Request $request): JsonResponse
    {
        $preference = $request->user()?->preference;

        $articles = $this->filterService->filter(
            $request,
            $preference?->preferred_sources    ?? [],
            $preference?->preferred_categories ?? [],
            $preference?->preferred_authors    ?? []
        );

        return response()->json($articles);
    }

    // ── Private ────────────────────────────────────────────────────────────

    private function validateFilters(Request $request): void
    {
        $request->validate([
            'q'        => 'nullable|string|max:255',
            'source'   => 'nullable|string|max:255',
            'provider' => 'nullable|string|in:newsapi,guardian,nytimes',
            'category' => 'nullable|string|max:100',
            'author'   => 'nullable|string|max:255',
            'from'     => 'nullable|date',
            'to'       => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
            'sort'     => 'nullable|string|in:published_at,title,created_at',
            'order'    => 'nullable|string|in:asc,desc',
        ]);
    }
}
