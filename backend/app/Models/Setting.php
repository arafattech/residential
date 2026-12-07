<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $table = 'settings';

    protected $guarded = [];

    protected static function booted(): void
    {
        $flush = function () {
            Cache::forget('site.settings');
            Cache::forget('site.layout');
        };
        static::saved($flush);
        static::deleted($flush);
    }

    /** All settings as key => value (cached). */
    public static function map(): array
    {
        return Cache::rememberForever('site.settings', fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function put(string $key, ?string $value, string $group = 'general'): void
    {
        static::updateOrCreate(['key' => $key], ['group' => $group, 'value' => $value]);
    }
}
