<?php

namespace App\Jobs;

use App\Services\NewsAggregatorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * FetchArticlesJob
 *
 * SRP  — Only dispatches aggregation work to the queue.
 * DIP  — Depends on NewsAggregatorService abstraction, not individual services.
 */
class FetchArticlesJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;
    public int $tries   = 3;

    public function __construct(
        public readonly string $provider = 'all'
    ) {}

    public function handle(NewsAggregatorService $aggregator): void
    {
        $results = $aggregator->aggregate($this->provider);
        $total   = array_sum($results);

        foreach ($results as $provider => $count) {
            Log::info("FetchArticlesJob [{$provider}]: {$count} new articles.");
        }

        Log::info("FetchArticlesJob: Total {$total} new articles stored.");
    }
}
