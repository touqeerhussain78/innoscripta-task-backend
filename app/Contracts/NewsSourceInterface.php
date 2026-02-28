<?php

namespace App\Contracts;

interface NewsSourceInterface
{
    /**
     * Fetch articles from the data source and store them in the database.
     *
     * @return int Number of NEW articles stored
     */
    public function fetchAndStore(): int;

    /**
     * Return the unique provider identifier (e.g. 'newsapi', 'guardian').
     */
    public function getProviderName(): string;
}
