<?php

namespace App\Services;

use App\Contracts\NewsSourceInterface;
use Illuminate\Support\Facades\Log;

/**
 * NewsAggregatorService
 *
 * SRP  — Solely orchestrates multiple providers; knows nothing about fetching.
 * OCP  — Add a new provider by injecting a new NewsSourceInterface binding;
 *         this class never needs to change.
 * DIP  — Depends on the NewsSourceInterface abstraction, not concrete classes.
 */
class NewsAggregatorService
{
    /** @param NewsSourceInterface[] $providers */
    public function __construct(
        private readonly array $providers
    ) {}

    /**
     * Run all (or a specific) provider(s) and return total new articles stored.
     *
     * @param  string $provider  'all' | provider name (e.g. 'guardian')
     * @return array<string, int>  Map of provider => articles stored
     */
    public function aggregate(string $provider = 'all'): array
    {
        $results = [];

        foreach ($this->providers as $service) {
            if ($provider !== 'all' && $service->getProviderName() !== $provider) {
                continue;
            }

            try {
                $count = $service->fetchAndStore();
                $results[$service->getProviderName()] = $count;
                Log::info("[NewsAggregator] {$service->getProviderName()}: {$count} new articles.");
            } catch (\Throwable $e) {
                Log::error("[NewsAggregator] {$service->getProviderName()} failed: " . $e->getMessage());
                $results[$service->getProviderName()] = 0;
            }
        }

        return $results;
    }

    /**
     * Total articles stored across all providers.
     */
    public function aggregateTotal(string $provider = 'all'): int
    {
        return array_sum($this->aggregate($provider));
    }
}
