<?php

namespace App\Services;

/**
 * GuardianService
 *
 * SRP  — Only responsible for fetching & storing Guardian articles.
 * OCP  — Extend BaseNewsService without modifying it.
 * LSP  — Can replace any NewsSourceInterface reference transparently.
 */
class GuardianService extends BaseNewsService
{
    private const BASE_URL = 'https://content.guardianapis.com/';
    private const SECTIONS = [
        'technology', 'science', 'business', 'sport',
        'culture', 'politics', 'environment', 'world',
    ];

    public function getProviderName(): string
    {
        return 'guardian';
    }

    public function fetchAndStore(): int
    {
        $source = $this->resolveSource('The Guardian', [
            'external_id' => 'the-guardian',
            'url'         => 'https://www.theguardian.com',
            'country'     => 'gb',
        ]);

        $total = 0;

        foreach (self::SECTIONS as $section) {
            try {
                $articles = $this->fetchSection($section);
                $total   += $this->processArticles($articles, $section, $source->id);
            } catch (\Throwable $e) {
                $this->logError("section={$section}", $e);
            }
        }

        return $total;
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function fetchSection(string $section): array
    {
        $response = $this->client->get(self::BASE_URL . 'search', [
            'query' => [
                'api-key'     => config('services.guardian.key'),
                'section'     => $section,
                'page-size'   => 50,
                'show-fields' => 'headline,byline,trailText,body,thumbnail',
                'order-by'    => 'newest',
            ],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        return $data['response']['results'] ?? [];
    }

    private function processArticles(array $articles, string $section, int $sourceId): int
    {
        $count = 0;

        foreach ($articles as $item) {
            if (empty($item['webUrl'])) continue;

            $fields = $item['fields'] ?? [];

            $saved = $this->upsertArticle([
                'external_id'  => $item['id'] ?? md5($item['webUrl']),
                'title'        => $fields['headline'] ?? $item['webTitle'] ?? 'Untitled',
                'description'  => $fields['trailText'] ?? null,
                'content'      => strip_tags($fields['body'] ?? ''),
                'author'       => $fields['byline'] ?? null,
                'source_name'  => 'The Guardian',
                'api_provider' => $this->getProviderName(),
                'source_id'    => $sourceId,
                'category'     => $section,
                'url'          => $item['webUrl'],
                'url_to_image' => $fields['thumbnail'] ?? null,
                'published_at' => $this->parseDate($item['webPublicationDate'] ?? null),
                'raw_data'     => $item,
            ]);

            if ($saved) $count++;
        }

        return $count;
    }
}
