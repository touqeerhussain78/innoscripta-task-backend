<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    protected $fillable = [
        'external_id',
        'title',
        'description',
        'content',
        'author',
        'source_name',
        'api_provider',
        'source_id',
        'category',
        'url',
        'url_to_image',
        'published_at',
        'raw_data',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'raw_data'     => 'array',
    ];

    protected $hidden = ['raw_data'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    // ── Scopes ──────────────────────────────────────────────────────────────

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (!$keyword) return $query;

        return $query->where(function (Builder $q) use ($keyword) {
            $q->where('title', 'like', "%{$keyword}%")
              ->orWhere('description', 'like', "%{$keyword}%")
              ->orWhere('content', 'like', "%{$keyword}%");
        });
    }

    public function scopeByProvider(Builder $query, ?string $provider): Builder
    {
        return $provider ? $query->where('api_provider', $provider) : $query;
    }

    public function scopeByCategory(Builder $query, ?string $category): Builder
    {
        return $category ? $query->where('category', $category) : $query;
    }

    public function scopeByAuthor(Builder $query, ?string $author): Builder
    {
        return $author ? $query->where('author', 'like', "%{$author}%") : $query;
    }

    public function scopeBySource(Builder $query, ?string $source): Builder
    {
        return $source ? $query->where('source_name', 'like', "%{$source}%") : $query;
    }

    public function scopeFromDate(Builder $query, ?string $date): Builder
    {
        return $date ? $query->whereDate('published_at', '>=', $date) : $query;
    }

    public function scopeToDate(Builder $query, ?string $date): Builder
    {
        return $date ? $query->whereDate('published_at', '<=', $date) : $query;
    }

    public function scopeByProviders(Builder $query, ?array $providers): Builder
    {
        return ($providers && count($providers))
            ? $query->whereIn('api_provider', $providers)
            : $query;
    }

    public function scopeByCategories(Builder $query, ?array $categories): Builder
    {
        return ($categories && count($categories))
            ? $query->whereIn('category', $categories)
            : $query;
    }

    public function scopeByAuthors(Builder $query, ?array $authors): Builder
    {
        if (!$authors || !count($authors)) return $query;

        return $query->where(function (Builder $q) use ($authors) {
            foreach ($authors as $author) {
                $q->orWhere('author', 'like', "%{$author}%");
            }
        });
    }
}
