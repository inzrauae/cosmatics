<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'store.settings';

    /** Store settings: config defaults merged with values saved in the admin. */
    public static function store(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $saved = [];
            try {
                foreach (static::all() as $row) {
                    if (str_starts_with($row->key, '_')) continue; // "_" keys are internal flags, not settings
                    $saved[$row->key] = json_decode($row->value, true);
                }
            } catch (\Throwable) {
                // table not migrated yet
            }

            return array_replace_recursive(config('store.defaults'), $saved);
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(static::store(), $key, $default);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    public static function notifyEmail(): ?string
    {
        return static::get('notifyEmail') ?: static::get('email');
    }
}
