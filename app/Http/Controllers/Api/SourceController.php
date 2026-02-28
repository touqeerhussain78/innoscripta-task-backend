<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Source;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SourceController extends Controller
{
    /**
     * GET /api/sources
     * Returns all active sources, optionally filtered by provider.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'provider' => 'nullable|string|in:newsapi,guardian,nytimes',
        ]);

        $sources = Source::query()
            ->when($request->filled('provider'), fn ($q) => $q->where('api_provider', $request->input('provider')))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'api_provider', 'category', 'language', 'country', 'url']);

        return response()->json(['data' => $sources]);
    }

    /**
     * GET /api/sources/{id}
     */
    public function show(int $id): JsonResponse
    {
        $source = Source::findOrFail($id);

        return response()->json(['data' => $source]);
    }

    /**
     * GET /api/providers
     * Returns the list of available API providers.
     */
    public function providers(): JsonResponse
    {
        $providers = [
            ['id' => 'newsapi',  'name' => 'NewsAPI',           'url' => 'https://newsapi.org'],
            ['id' => 'guardian', 'name' => 'The Guardian',      'url' => 'https://www.theguardian.com'],
            ['id' => 'nytimes',  'name' => 'New York Times',    'url' => 'https://www.nytimes.com'],
        ];

        return response()->json(['data' => $providers]);
    }
}
