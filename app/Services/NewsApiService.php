<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * NewsApiService
 *
 * SRP  — Only responsible for fetching & storing NewsAPI articles.
 * OCP  — Extend BaseNewsService without modifying it.
 * LSP  — Can replace any NewsSourceInterface reference transparently.
 */
class NewsApiService extends BaseNewsService
{
    private const BASE_URL   = 'https://newsapi.org/v2/';
    private const CATEGORIES = [
        'business', 'entertainment', 'general',
        'health', 'science', 'sports', 'technology',
    ];

    public function getProviderName(): string
    {
        return 'newsapi';
    }

    public function fetchAndStore(): int
    {
        $total = 0;

        foreach (self::CATEGORIES as $category) {
            try {
                $articles = $this->fetchCategory($category);
                $total   += $this->processArticles($articles, $category);
            } catch (\Throwable $e) {
                $this->logError("category={$category}", $e);
            }
        }

        return $total;
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function fetchCategory(string $category): array
    {
        $response = $this->client->get(self::BASE_URL . 'top-headlines', [
            'query' => [
                'apiKey'   => config('services.newsapi.key'),
                'category' => $category,
                'language' => 'en',
                'pageSize' => 100,
            ],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        return $data['articles'] ?? [];
    }

    private function processArticles(array $articles, string $category): int
    {
        $count = 0;

        foreach ($articles as $item) {
            if ($this->isInvalid($item)) {
                continue;
            }

            $source = $this->resolveSource(
                $item['source']['name'] ?? 'NewsAPI',
                ['external_id' => $item['source']['id'] ?? null, 'category' => $category]
            );

            $saved = $this->upsertArticle([
                'external_id'  => md5($item['url']),
                'title'        => $item['title'] ?? 'Untitled',
                'description'  => $item['description'] ?? null,
                'content'      => $item['content'] ?? null,
                'author'       => $item['author'] ?? null,
                'source_name'  => $source->name,
                'api_provider' => $this->getProviderName(),
                'source_id'    => $source->id,
                'category'     => $category,
                'url'          => $item['url'],
                'url_to_image' => $item['urlToImage'] ?? null,
                'published_at' => $this->parseDate($item['publishedAt'] ?? null),
                'raw_data'     => $item,
            ]);

            if ($saved) $count++;
        }

        return $count;
    }

    private function isInvalid(array $item): bool
    {
        return empty($item['url']) || $item['url'] === 'https://removed.com';
    }
}
