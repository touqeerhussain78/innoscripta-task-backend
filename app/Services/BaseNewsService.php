<?php

namespace App\Services;

use App\Contracts\NewsSourceInterface;
use App\Models\Article;
use App\Models\Source;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * BaseNewsService
 *
 * Provides shared, reusable helpers for all concrete news services.
 * Follows DRY — no upsert or source-resolve logic is duplicated across providers.
 * Follows SRP — only handles data persistence, not fetching (left to subclasses).
 */
abstract class BaseNewsService implements NewsSourceInterface
{
    protected Client $client;

    public function __construct()
    {
        $this->client = new Client(['timeout' => 30]);
    }

    // ── Template method — subclasses implement their own fetch logic ─────────
    abstract public function fetchAndStore(): int;
    abstract public function getProviderName(): string;

    // ── Shared helpers (DRY) ─────────────────────────────────────────────────

    /**
     * Upsert a single article record.
     * Returns true if the article was newly created.
     */
    protected function upsertArticle(array $data): bool
    {
        try {
            $article = Article::updateOrCreate(
                ['url' => $data['url']],
                $data
            );
            return $article->wasRecentlyCreated;
        } catch (\Throwable $e) {
            Log::error("[{$this->getProviderName()}] Article upsert failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Find or create a Source record by slug.
     */
    protected function resolveSource(string $name, array $extra = []): Source
    {
        $slug = Str::slug($name);

        return Source::updateOrCreate(
            ['slug' => $slug],
            array_merge([
                'name'         => $name,
                'api_provider' => $this->getProviderName(),
                'language'     => 'en',
            ], $extra)
        );
    }

    /**
     * Parse a date string safely, falling back to now().
     */
    protected function parseDate(?string $date): Carbon
    {
        if (!$date) return now();

        try {
            return Carbon::parse($date);
        } catch (\Throwable) {
            return now();
        }
    }

    /**
     * Log a per-provider error with consistent formatting.
     */
    protected function logError(string $context, \Throwable $e): void
    {
        Log::error("[{$this->getProviderName()}] {$context}: " . $e->getMessage());
    }
}
