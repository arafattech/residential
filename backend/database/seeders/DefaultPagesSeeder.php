<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\Frontend;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The starting pages of the website: Home, Who We Are, Our Services, Our Equipment, Our Team, Our Clients, Projects (its header),
 * Contact and Contact Us.
 *
 * A new database has no pages at all, and the admin cannot create these ones (only edit them), so every menu link would answer
 * "not found". The pages are in database/seeders/assets/pages/pages.json and their images in assets/pages/images/ (both kept in
 * git); an image keeps the same path on the public disk (storage/app/public, which git ignores), so no file is copied by hand.
 *
 * Safe to re-run: a page whose address already exists (the admin may have edited it) is never touched, and an image already on
 * the disk is never replaced. A featured project or team member that is not in the database yet is simply left out of the page.
 */
class DefaultPagesSeeder extends Seeder
{
    public function run(): void
    {
        $dir = __DIR__.'/assets/pages';
        $pages = json_decode((string) file_get_contents($dir.'/pages.json'), true, flags: JSON_THROW_ON_ERROR);
        $disk = Storage::disk('public');
        $created = false;

        foreach ($pages as $row) {
            if (Page::query()->where('path', $row['path'])->exists()) {
                continue;
            }

            foreach ($this->imagePaths([$row['blocks'], $row['data'], $row['og_image']]) as $path) {
                $source = $dir.'/images/'.$path;
                if (is_file($source) && ! $disk->exists($path)) {
                    $disk->put($path, file_get_contents($source));
                }
            }

            (new Page($row + ['is_published' => true, 'published_at' => now()]))->saveQuietly();
            $created = true;
        }

        if ($created) {
            Frontend::revalidate(['pages']); // once for all the pages
        }
    }

    /** @return list<string> every image {path: ...} found anywhere in the value */
    private function imagePaths(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $paths = isset($value['path']) && is_string($value['path']) ? [$value['path']] : [];
        foreach ($value as $item) {
            $paths = [...$paths, ...$this->imagePaths($item)];
        }

        return array_values(array_unique($paths));
    }
}
