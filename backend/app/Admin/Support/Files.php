<?php

namespace App\Admin\Support;

use Illuminate\Support\Facades\Storage;

/** The one place that turns a stored file path into the address the browser can open. */
class Files
{
    public static function url(mixed $path): ?string
    {
        if (is_array($path)) {
            $path = $path['path'] ?? null;
        }
        if (! is_string($path) || $path === '') {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public static function isImage(?string $path): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|gif|webp|avif|svg|bmp)(\?.*)?$/i', (string) $path);
    }
}
