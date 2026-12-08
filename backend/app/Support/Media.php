<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Turns stored image values (object with `path`, or a bare path string) into API image objects. */
class Media
{
    /** @return array{url: string, alt: string, width: int|null, height: int|null}|null */
    public static function image(mixed $value, string $alt = ''): ?array
    {
        $path = is_array($value) ? ($value['path'] ?? null) : (is_string($value) ? $value : null);
        if (! is_string($path) || $path === '') {
            return null;
        }
        $w = is_array($value) && ! empty($value['width']) ? (int) $value['width'] : null;
        $h = is_array($value) && ! empty($value['height']) ? (int) $value['height'] : null;
        if (! $w || ! $h) {
            // Images uploaded in the admin carry no size; read it from the file so the site can reserve space.
            $file = Storage::disk('public')->path($path);
            $size = is_file($file) ? @getimagesize($file) : false;
            if ($size) {
                [$w, $h] = [$size[0], $size[1]];
            }
        }
        $stored = is_array($value) ? (string) ($value['alt'] ?? '') : '';

        return [
            'url' => Storage::disk('public')->url($path),
            // Imported alt texts are often file names ("Swimmingpool-01-Feroza"); only keep real sentences.
            'alt' => self::isSentence($stored) ? $stored : $alt,
            'width' => $w,
            'height' => $h,
        ];
    }

    /** A real description, not a file name like "Pinnacle Completed Temp (7)" or "Cam_1.jpg". */
    private static function isSentence(string $alt): bool
    {
        return str_contains($alt, ' ') && strlen($alt) > 12
            && ! preg_match('/\(\d+\)\s*$/', $alt)
            && ! preg_match('/\.(jpe?g|png|webp|gif|svg|avif)$/i', $alt)
            && ! preg_match('/\b(temp|copy|untitled|img|dsc|image)\s*[-_(]?\d+/i', $alt);
    }

    public static function isImage(mixed $v): bool
    {
        return is_array($v) && isset($v['path']) && is_string($v['path']);
    }
}
