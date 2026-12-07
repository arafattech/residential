<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Models\Slider;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class LayoutController extends Controller
{
    /** CSS variable => theme setting key. The frontend writes these onto :root (prefix is --site- to avoid clashing with Tailwind's --color-*). */
    private const CSS_VARS = [
        '--site-bg' => 'color_bg_light',
        '--site-bg-dark' => 'color_bg_dark',
        '--site-text' => 'color_text',
        '--site-text-dark' => 'color_text_dark',
        '--site-accent' => 'color_accent',
        '--site-accent-alt' => 'color_accent_alt',
        '--site-footer' => 'color_footer_bg',
        '--site-footer-dark' => 'color_footer_bg_dark',
        '--site-filter-bar' => 'color_filter_bar',
        '--site-amenities' => 'color_amenities_bg',
        '--site-menu' => 'color_menu_bg',
        '--site-grey' => 'color_light_grey',
    ];

    /** GET /api/v1/layout: everything the header, menu panel, footer and theme need. */
    public function layout(): JsonResponse
    {
        return response()->json(Cache::rememberForever('site.layout', fn () => $this->build()));
    }

    /** GET /api/v1/sliders/{key} */
    public function slider(string $key): JsonResponse
    {
        $slider = Slider::query()->where('key', $key)->where('is_active', true)->firstOrFail();

        return response()->json([
            'key' => $slider->key,
            'name' => $slider->name,
            'slides' => $slider->slides()->where('is_active', true)->get()->map(fn ($s) => [
                'id' => $s->id,
                'title' => $s->title,
                'subtitle' => $s->subtitle,
                'body' => $s->body,
                'image' => $this->fileUrl($s->image),
                'image_alt' => $s->image_alt ?: $s->title,
                'link_label' => $s->link_label,
                'link_url' => $s->link_url,
            ])->values(),
        ]);
    }

    private function build(): array
    {
        $s = Setting::query()->pluck('value', 'key')->all();
        $pick = fn (array $keys) => Arr::only($s, $keys) + array_fill_keys($keys, '');

        $theme = $pick(array_merge(array_values(self::CSS_VARS), ['font_family']));
        $css = [];
        foreach (self::CSS_VARS as $var => $key) {
            if (($theme[$key] ?? '') !== '') {
                $css[$var] = $theme[$key];
            }
        }

        return [
            'site' => $pick(['site_name', 'tagline', 'site_title', 'title_suffix', 'meta_description', 'twitter_handle', 'search_console_tag', 'bing_verification']) + ['og_default_image' => $this->fileUrl($s['og_default_image'] ?? null)],
            'contact' => $pick(['hotline', 'sales_phone', 'whatsapp', 'email', 'land_email', 'address']),
            'social' => $pick(['facebook', 'instagram', 'youtube', 'linkedin', 'tiktok']),
            'footer' => $pick(['copyright', 'footer_text']),
            'analytics' => $pick(['gtm_id', 'ga4_id', 'meta_pixel_id', 'clarity_id']),
            'map_api_key' => $s['map_api_key'] ?? '',
            'theme' => [
                'colors' => Arr::only($theme, array_values(self::CSS_VARS)),
                'css_variables' => $css,
                'font_family' => $theme['font_family'] ?: 'Avenir',
                'logo_light' => $this->fileUrl($s['logo_light'] ?? null),
                'logo_dark' => $this->fileUrl($s['logo_dark'] ?? null),
                'favicon' => $this->fileUrl($s['favicon'] ?? null),
                'loader' => $this->fileUrl($s['loader'] ?? null),
            ],
            'menu' => $this->menu(),
        ];
    }

    private function menu(): array
    {
        $items = MenuItem::query()->where('menu', 'main')->where('is_active', true)->orderBy('sort_order')->get();
        $byParent = $items->groupBy('parent_id');
        $node = function (MenuItem $i) use (&$node, $byParent): array {
            return [
                'id' => $i->id,
                'label' => $i->label,
                'url' => $i->url,
                'new_tab' => $i->open_in_new_tab,
                'children' => ($byParent[$i->id] ?? collect())->map($node)->values()->all(),
            ];
        };

        return ($byParent[null] ?? collect())->map($node)->values()->all();
    }

    private function fileUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
