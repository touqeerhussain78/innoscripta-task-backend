<?php

namespace App\Services;

/**
 * NYTimesService
 *
 * SRP  — Only responsible for fetching & storing NYTimes articles.
 * OCP  — Extend BaseNewsService without modifying it.
 * LSP  — Can replace any NewsSourceInterface reference transparently.
 */
class NYTimesService extends BaseNewsService
{
    private const BASE_URL  = 'https://api.nytimes.com/svc/';
    private const SECTIONS  = [
        'technology', 'science', 'business',
        'sports', 'arts', 'health', 'world', 'politics',
    ];
    // NYT rate limit: 5 req/s — 250ms gap keeps us safely under.
    private const RATE_LIMIT_US = 250_000;

    public function getProviderName(): string
    {
        return 'nytimes';
    }

    public function fetchAndStore(): int
    {
        $source = $this->resolveSource('The New York Times', [
            'external_id' => 'nytimes',
            'url'         => 'https://www.nytimes.com',
            'country'     => 'us',
        ]);

        $total = 0;

        foreach (self::SECTIONS as $section) {
            try {
                $articles = $this->fetchSection($section);
                $total   += $this->processArticles($articles, $section, $source->id);
            } catch (\Throwable $e) {
                $this->logError("section={$section}", $e);
            }

            usleep(self::RATE_LIMIT_US);
        }

        return $total;
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function fetchSection(string $section): array
    {
        $response = $this->client->get(self::BASE_URL . "topstories/v2/{$section}.json", [
            'query' => ['api-key' => config('services.nytimes.key')],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        return $data['results'] ?? [];
    }

    private function processArticles(array $articles, string $section, int $sourceId): int
    {
        $count = 0;

        foreach ($articles as $item) {
            if (empty($item['url'])) continue;

            $saved = $this->upsertArticle([
                'external_id'  => md5($item['url']),
                'title'        => $item['title'] ?? 'Untitled',
                'description'  => $item['abstract'] ?? null,
                'content'      => $item['abstract'] ?? null,
                'author'       => $item['byline'] ?? null,
                'source_name'  => 'The New York Times',
                'api_provider' => $this->getProviderName(),
                'source_id'    => $sourceId,
                'category'     => $section,
                'url'          => $item['url'],
                'url_to_image' => $this->extractImage($item['multimedia'] ?? []),
                'published_at' => $this->parseDate($item['published_date'] ?? null),
                'raw_data'     => $item,
            ]);

            if ($saved) $count++;
        }

        return $count;
    }

    private function extractImage(array $multimedia): ?string
    {
        foreach ($multimedia as $media) {
            if (($media['format'] ?? '') === 'Super Jumbo') {
                return $media['url'];
            }
        }

        return $multimedia[0]['url'] ?? null;
    }
}
