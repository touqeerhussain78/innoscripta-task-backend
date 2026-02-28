<?php

namespace App\Console\Commands;

use App\Services\NewsAggregatorService;
use Illuminate\Console\Command;

/**
 * FetchArticlesCommand  (php artisan news:fetch)
 *
 * SRP  — Only responsible for CLI I/O; delegates work to NewsAggregatorService.
 * DIP  — Depends on the aggregator abstraction, not individual provider classes.
 */
class FetchArticlesCommand extends Command
{
    protected $signature = 'news:fetch
                            {--provider=all : Provider to fetch (all|newsapi|guardian|nytimes)}';

    protected $description = 'Fetch and store articles from configured news providers';

    public function handle(NewsAggregatorService $aggregator): int
    {
        $provider = $this->option('provider');

        $this->info("Starting article fetch — provider: <comment>{$provider}</comment>");

        $results = $aggregator->aggregate($provider);

        $rows = [];
        foreach ($results as $name => $count) {
            $rows[] = [$name, $count];
            $this->line("  ✓ <info>{$name}</info>: {$count} new article(s) stored.");
        }

        $total = array_sum($results);
        $this->newLine();
        $this->info("Total new articles stored: <comment>{$total}</comment>");

        return Command::SUCCESS;
    }
}
