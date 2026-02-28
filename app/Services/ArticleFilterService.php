<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/**
 * ArticleFilterService
 *
 * SRP  — Sole responsibility: build a filtered, paginated article query.
 * DRY  — All filter logic lives here; controllers stay thin and don't repeat it.
 * KISS — Simple method, clear parameter mapping, no magic.
 */
class ArticleFilterService
{
    private const SORTABLE  = ['published_at', 'title', 'created_at'];
    private const MAX_PER_PAGE = 100;
    private const DEFAULT_PER_PAGE = 15;

    /**
     * Build a filtered + paginated query from a request.
     */
    public function filter(Request $request, ?array $preferredSources = null, ?array $preferredCategories = null, ?array $preferredAuthors = null): LengthAwarePaginator
    {
        $sort    = in_array($request->input('sort'), self::SORTABLE) ? $request->input('sort') : 'published_at';
        $order   = $request->input('order', 'desc') === 'asc' ? 'asc' : 'desc';
        $perPage = min($request->integer('per_page', self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE);

        return Article::query()
            ->with('source:id,name,slug,url')
            // Explicit request filters
            ->search($request->input('q'))
            ->bySource($request->input('source'))
            ->byProvider($request->input('provider'))
            ->byCategory($request->input('category'))
            ->byAuthor($request->input('author'))
            ->fromDate($request->input('from'))
            ->toDate($request->input('to'))
            // Optional preference-based filters (personalized feed)
            ->byProviders($preferredSources ?? [])
            ->byCategories($preferredCategories ?? [])
            ->byAuthors($preferredAuthors ?? [])
            ->orderBy($sort, $order)
            ->paginate($perPage);
    }
}
