<?php

namespace App\Providers;

use App\Contracts\NewsSourceInterface;
use App\Services\GuardianService;
use App\Services\NewsAggregatorService;
use App\Services\NewsApiService;
use App\Services\NYTimesService;
use Illuminate\Support\ServiceProvider;

/**
 * NewsServiceProvider
 *
 * DIP  — Binds concrete implementations to the NewsSourceInterface abstraction.
 * OCP  — To add a new provider, register it here only — no other class changes.
 * SRP  — Solely responsible for wiring the news service dependency graph.
 */
class NewsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind each concrete service to the interface (tagged collection)
        $this->app->bind(NewsApiService::class);
        $this->app->bind(GuardianService::class);
        $this->app->bind(NYTimesService::class);

        // Tag all providers so the aggregator can receive them via DI
        $this->app->tag([
            NewsApiService::class,
            GuardianService::class,
            NYTimesService::class,
        ], 'news.providers');

        // Bind the aggregator — inject the tagged providers array
        $this->app->bind(NewsAggregatorService::class, function ($app) {
            return new NewsAggregatorService(
                iterator_to_array($app->tagged('news.providers'))
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
