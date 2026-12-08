<?php

namespace App\Models;

use App\Support\Frontend;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Redirect extends Model
{
    protected $table = 'redirects';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'status_code' => 'integer'];
    }

    protected static function booted(): void
    {
        $flush = function () {
            Cache::forget('site.redirects');
            Frontend::revalidate(['redirects']);
        };
        static::saved($flush);
        static::deleted($flush);
    }

    /** Always a path that starts with one slash and has no trailing slash, no query. */
    public static function normalize(string $path): string
    {
        $path = '/'.trim(parse_url(trim($path), PHP_URL_PATH) ?: '/', '/');

        return $path;
    }

    public function setFromPathAttribute(string $value): void
    {
        $this->attributes['from_path'] = self::normalize($value);
    }

    /** Remember an old address when a slug changes: /projects/old => /projects/new. */
    public static function remember(string $from, string $to): void
    {
        $from = self::normalize($from);
        $to = self::normalize($to);
        if ($from === $to) {
            return;
        }
        // a redirect that pointed at the old address now points at the new one (no chains)
        static::where('to_url', $from)->update(['to_url' => $to]);
        // coming back to an address that was redirected: drop that redirect
        static::where('from_path', $to)->delete();
        static::updateOrCreate(['from_path' => $from], ['to_url' => $to, 'status_code' => 301, 'is_active' => true, 'note' => 'Added automatically: address changed']);
    }
}
