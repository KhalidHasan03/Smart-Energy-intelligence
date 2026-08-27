<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class Setting
{
    private const CACHE_KEY = 'settings.all';

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return $all[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): mixed
    {
        $setting = \App\Models\Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget(self::CACHE_KEY);

        return $setting->value;
    }

    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            return \App\Models\Setting::query()
                ->pluck('value', 'key')
                ->toArray();
        });
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
