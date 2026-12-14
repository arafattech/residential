<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Access;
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
    /** setting key => group. Anything not listed here is ignored on save. */
    public const GROUPS = [
        'contact' => ['site_name', 'tagline', 'hotline', 'sales_phone', 'whatsapp', 'email', 'land_email', 'address'],
        'social' => ['facebook', 'instagram', 'youtube', 'linkedin', 'tiktok'],
        'brochure' => ['brochure_file', 'brochure_label', 'brochure_in_header', 'brochure_in_menu'],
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
        abort_unless(Access::can($request->user(), 'site-settings.view'), 403);
        $fields = self::fields();

        return view('admin.settings.edit', [
            'fields' => $fields,
            // a switch that was never saved is ON: the Brochure shows in both places until someone switches one off
            'values' => array_replace(Schema::hydrate($fields, Setting::map() + ['brochure_in_header' => '1', 'brochure_in_menu' => '1']), old()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Access::can($request->user(), 'site-settings.edit'), 403);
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
                Field::tab('Brochure', [
                    Field::section('Brochure button', [
                        Field::document('brochure_file', 'Brochure (PDF)')
                            ->help('Upload a PDF (up to 20 MB). Visitors read it on the Brochure page of the website and can download it. Choose below where the Brochure button shows. Click Remove and save to take the Brochure down.')
                            ->rule(fn (string $attribute, mixed $value, \Closure $fail) => ! str_starts_with((string) $value, 'documents/') || ! str_ends_with(strtolower((string) $value), '.pdf')
                                ? $fail('Upload the Brochure as a PDF file.')
                                : null),
                        Field::text('brochure_label')->label('Button name')->placeholderText('Brochure')
                            ->help('The words on the button, in the menu and on the Brochure page. Leave empty for “Brochure”.'),
                    ])->columns(1),
                    Field::section('Where it shows', [
                        Field::toggle('brochure_in_header')->label('Show in the top bar (header)')
                            ->help('A Brochure button next to LIGHT / MENU on every page.'),
                        Field::toggle('brochure_in_menu')->label('Show in the slide-out menu (sidebar)')
                            ->help('A Brochure link at the end of the list when the visitor opens MENU.'),
                    ])->columns(1)->description('Switch them on or off on their own: both, only one, or none. With both off the PDF is still reachable at /brochure for anyone who has the link. Click Remove above to close the page too.'),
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
