<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Setting;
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
            'menu' => MenuItem::tree(),
            'brochure' => $this->brochure($s),
        ];
    }

    /** The Brochure (Admin > Site settings > Brochure): the PDF, its name and where it shows; null = no PDF uploaded, nothing shows. */
    private function brochure(array $settings): ?array
    {
        $path = BrochureController::path($settings);
        if ($path === null) {
            return null;
        }

        // a switch that was never saved counts as ON (Admin > Site settings > Brochure > Where it shows)
        $on = fn (string $key) => ! array_key_exists($key, $settings) || filter_var($settings[$key], FILTER_VALIDATE_BOOLEAN);

        return [
            'label' => trim((string) ($settings['brochure_label'] ?? '')) ?: 'Brochure',
            'url' => $this->fileUrl($path),
            'download_url' => rtrim((string) config('app.url'), '/').'/api/v1/brochure/download',
            'in_header' => $on('brochure_in_header'),
            'in_menu' => $on('brochure_in_menu'),
        ];
    }

    private function fileUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
