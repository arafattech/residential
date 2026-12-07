<?php

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Arr;

/**
 * Image upload fields for JSON content. Images are stored as {path, ...} objects (path on the public disk);
 * the form shows/edits the plain path and writes the object back.
 */
class ImageFields
{
    public static function path(mixed $v): ?string
    {
        if (is_array($v)) {
            return isset($v['path']) && is_string($v['path']) && $v['path'] !== '' ? $v['path'] : null;
        }

        return is_string($v) && $v !== '' ? $v : null;
    }

    public static function single(string $name, string $label, string $directory = 'projects'): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')->directory($directory)->visibility('public')
            ->imagePreviewHeight('140')
            ->maxSize(15360)
            ->formatStateUsing(fn ($state) => self::path($state))
            ->dehydrateStateUsing(function ($state) {
                $path = is_array($state) ? Arr::first($state) : $state;

                return $path ? ['path' => $path] : null;
            });
    }

    public static function many(string $name, string $label, string $directory = 'projects'): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->multiple()->reorderable()->panelLayout('grid')
            ->disk('public')->directory($directory)->visibility('public')
            ->imagePreviewHeight('110')
            ->maxSize(15360)
            ->formatStateUsing(fn ($state) => collect(is_array($state) ? $state : [])->map(fn ($x) => self::path($x))->filter()->values()->all())
            ->dehydrateStateUsing(fn ($state) => collect(is_array($state) ? $state : [])->map(fn ($p) => ['path' => $p])->values()->all());
    }

    /** A short video (mp4) stored on the public disk; the form edits the plain path. */
    public static function video(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->acceptedFileTypes(['video/mp4', 'video/webm'])
            ->disk('public')->directory('videos')->visibility('public')
            ->maxSize(51200)
            ->helperText('MP4, up to 50 MB. Keep it short (5 to 15 seconds); it plays muted and looped.');
    }
}
