<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'slug', 'brand', 'name', 'size', 'short', 'price', 'compare_at', 'stock', 'tag', 'images',
        'categories', 'skin', 'benefits', 'description', 'how_to', 'ingredients', 'expiry', 'origin',
        'is_active', 'sort_order',
    ];

    protected $casts = [
        'images' => 'array',
        'categories' => 'array',
        'skin' => 'array',
        'benefits' => 'array',
        'ingredients' => 'array',
        'is_active' => 'boolean',
        'price' => 'integer',
        'compare_at' => 'integer',
        'stock' => 'integer',
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->brand} {$this->name}");
    }

    /** Shape expected by the storefront JavaScript (same as the original js/data.js). */
    public function toStorefront(): array
    {
        $p = [
            'id' => $this->slug,
            'brand' => $this->brand,
            'name' => $this->name,
            'size' => (string) $this->size,
            'short' => (string) $this->short,
            'price' => $this->price,
            'compareAt' => $this->compare_at ?: null,
            'stock' => max(0, $this->stock),
            'images' => $this->images ?: ['icons/icon-512.png'],
            'cat' => $this->categories ?: [],
            'skin' => $this->skin ?: ['All skin types'],
            'benefits' => $this->benefits ?: [],
            'description' => (string) $this->description,
            'howTo' => (string) $this->how_to,
            'ingredients' => $this->ingredients ?: [],
        ];
        if ($this->tag) $p['tag'] = $this->tag;
        if ($this->expiry) $p['expiry'] = $this->expiry;
        if ($this->origin) $p['origin'] = $this->origin;

        return $p;
    }
}
