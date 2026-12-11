<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = ['code', 'percent', 'is_active', 'expires_at', 'max_uses', 'used_count'];

    protected $casts = ['is_active' => 'boolean', 'expires_at' => 'date'];

    public function setCodeAttribute($v): void
    {
        $this->attributes['code'] = strtoupper(trim($v));
    }

    public function scopeUsable(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'));
    }

    public static function findUsable(?string $code): ?self
    {
        return $code ? static::usable()->where('code', strtoupper(trim($code)))->first() : null;
    }
}
