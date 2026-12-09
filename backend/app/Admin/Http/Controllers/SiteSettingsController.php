<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Form\Field;
use App\Admin\Form\Schema;
use App\Admin\Support\Toast;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * One screen for all site-wide settings. Values live in the `settings` table (key/value, grouped) and are served to
 * the Next.js site by GET /api/v1/layout.
 */
class SiteSettingsController extends Controller
{
    public const ROLES = ['Super Admin', 'Admin'];

    /** setting key => group. Anything not listed here is ignored on save. */
    public const GROUPS = [
        'contact' => ['site_name', 'tagline', 'hotline', 'sales_phone', 'whatsapp', 'email', 'land_email', 'address'],
        'social' => ['facebook', 'instagram', 'youtube', 'linkedin', 'tiktok'],
        'footer' => ['copyright', 'footer_text'],
        'analytics' => ['gtm_id', 'ga4_id', 'meta_pixel_id', 'clarity_id'],
        'seo' => ['site_title', 'title_suffix', 'meta_description', 'og_default_image', 'twitter_handle', 'search_console_tag', 'bing_verification', 'robots_txt', 'map_api_key'],
        'theme' => [
            'color_bg_light', 'color_bg_dark', 'color_text', 'color_text_dark', 'color_accent', 'color_accent_alt',
            'color_footer_bg', 'color_footer_bg_dark', 'color_filter_bar', 'color_amenities_bg', 'color_menu_bg',
            'color_light_grey', 'font_family', 'logo_light', 'logo_dark', 'favicon', 'loader',
        ],
    ];

    public function edit(Request $request): View
    {
        abort_unless($request->user()?->hasAnyRole(self::ROLES), 403);
        $fields = self::fields();

        return view('admin.settings.edit', [
            'fields' => $fields,
            'values' => array_replace(Schema::hydrate($fields, Setting::map()), old()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(self::ROLES), 403);
        $fields = self::fields();
        $input = $request->except(['_token', '_method']);

        [$rules, $names] = Schema::rules($fields, $input, new Setting, null, 'edit');
        Validator::make($input, $rules, [], $names)->validate();

        $data = Schema::dehydrate($fields, $input, null, 'edit');
        foreach (self::GROUPS as $group => $keys) {
            foreach ($keys as $key) {
                Setting::put($key, (string) ($data[$key] ?? ''), $group);
            }
        }
        Toast::saved('settings');

        return redirect()->route('admin.site-settings', array_filter(['tab' => $request->input('_tab')]));
    }

    /** @return list<Field> */
    public static function fields(): array
    {
        $url = fn (string $name, string $label) => Field::url($name)->label($label);
        $color = fn (string $name, string $label) => Field::color($name)->label($label);
        $logo = fn (string $name, string $label) => Field::file($name, $label)->directory('branding');

        return [
            Field::tabs('settings', [
                Field::tab('Contact', [
                    Field::section('Company', [
                        Field::text('site_name')->label('Site name'),
                        Field::text('tagline')->label('Tagline'),
                    ])->columns(2),
                    Field::section('Phone, email, address', [
                        Field::text('hotline')->label('Hotline'),
                        Field::text('sales_phone')->label('Sales phone'),
                        Field::text('whatsapp')->label('WhatsApp number (digits only, with country code)'),
                        Field::email('email')->label('General email'),
                        Field::email('land_email')->label('Landowners email'),
                        Field::textarea('address', 3)->label('Address')->full(),
                    ])->columns(2),
                ]),
                Field::tab('Social', [
                    Field::section('Social links (menu panel and footer)', [
                        $url('facebook', 'Facebook'), $url('instagram', 'Instagram'), $url('youtube', 'YouTube'),
                        $url('linkedin', 'LinkedIn'), $url('tiktok', 'TikTok'),
                    ])->columns(2),
                ]),
                Field::tab('Footer', [
                    Field::section('Footer', [
                        Field::text('copyright')->label('Copyright line'),
                        Field::textarea('footer_text', 3)->label('Extra footer text'),
                    ]),
                ]),
                Field::tab('Analytics & SEO', [
                    Field::section('Tracking IDs', [
                        Field::text('gtm_id')->label('Google Tag Manager ID')->placeholderText('GTM-XXXXXXX'),
                        Field::text('ga4_id')->label('Google Analytics 4 ID')->placeholderText('G-XXXXXXXXXX'),
                        Field::text('meta_pixel_id')->label('Meta (Facebook) Pixel ID'),
                        Field::text('clarity_id')->label('Microsoft Clarity ID'),
                    ])->columns(2)->description('Leave empty to disable. Nothing is loaded without an ID.'),
                    Field::section('Search', [
                        Field::text('site_title')->label('Default page title'),
                        Field::text('title_suffix')->label('Title ending on every page')->placeholderText('| Shanta Holdings')
                            ->help('Added after each page title, for example "Gulshan Tower | Shanta Holdings". Leave empty for none.'),
                        Field::textarea('meta_description', 3)->label('Default meta description'),
                        $logo('og_default_image', 'Default share image (used when a page has none)')->help('1200 x 630 px works best.'),
                        Field::text('twitter_handle')->label('X (Twitter) handle')->placeholderText('@shantaholdings'),
                        Field::text('search_console_tag')->label('Google Search Console verification code')->help('Only the content value of the meta tag.'),
                        Field::text('bing_verification')->label('Bing Webmaster verification code')->help('Only the content value of the meta tag.'),
                        Field::textarea('robots_txt', 6)->label('robots.txt')->placeholderText("User-agent: *\nAllow: /\nDisallow: /admin")
                            ->help('Leave empty for the safe default (blocks admin, API and preview, points to the sitemap). The Sitemap line is always added.'),
                        Field::text('map_api_key')->label('Map API key'),
                    ])->columns(1),
                ]),
                Field::tab('Theme', [
                    Field::section('Colours', [
                        $color('color_bg_light', 'Page background (light)'),
                        $color('color_bg_dark', 'Page background (dark)'),
                        $color('color_text', 'Text (light)'),
                        $color('color_text_dark', 'Text (dark)'),
                        $color('color_accent', 'Accent (olive)'),
                        $color('color_accent_alt', 'Accent (alt)'),
                        $color('color_footer_bg', 'Footer background (light)'),
                        $color('color_footer_bg_dark', 'Footer background (dark)'),
                        $color('color_filter_bar', 'Project filter bar'),
                        $color('color_amenities_bg', 'Amenities section'),
                        $color('color_menu_bg', 'Menu panel'),
                        $color('color_light_grey', 'Light grey UI'),
                    ])->columns(3),
                    Field::section('Font and logos', [
                        Field::text('font_family')->label('Font family name')
                            ->help('Avenir is bundled with the site. Another name needs its font file added to the frontend.'),
                        $logo('logo_light', 'Logo (light mode)'),
                        $logo('logo_dark', 'Logo (dark mode)'),
                        $logo('favicon', 'Favicon'),
                        $logo('loader', 'Loader image')->help('Shown in the middle of the screen (100 x 100 px) while the site or the next page loads. A GIF, PNG, WebP or SVG with a transparent background works best. Leave empty for the default.'),
                    ])->columns(2),
                ]),
            ]),
        ];
    }
}
