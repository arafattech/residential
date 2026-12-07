<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * One screen for all site-wide settings. Values live in the `settings` table (key/value, grouped)
 * and are served to the Next.js site by GET /api/v1/layout.
 *
 * @property-read Schema $form
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?string $title = 'Site Settings';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed> */
    public ?array $data = [];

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

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin']);
    }

    public function mount(): void
    {
        $this->form->fill(Setting::map());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $url = fn (string $name, string $label) => TextInput::make($name)->label($label)->url();
        $color = fn (string $name, string $label) => ColorPicker::make($name)->label($label);
        $logo = fn (string $name, string $label) => FileUpload::make($name)->label($label)
            ->disk('public')->directory('branding')->visibility('public')
            ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp', 'image/jpeg', 'image/gif']);

        return $schema->components([
            Tabs::make('settings')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make('Contact')->schema([
                    Section::make('Company')->columns(2)->schema([
                        TextInput::make('site_name')->label('Site name'),
                        TextInput::make('tagline')->label('Tagline'),
                    ]),
                    Section::make('Phone, email, address')->columns(2)->schema([
                        TextInput::make('hotline')->label('Hotline'),
                        TextInput::make('sales_phone')->label('Sales phone'),
                        TextInput::make('whatsapp')->label('WhatsApp number (digits only, with country code)'),
                        TextInput::make('email')->label('General email')->email(),
                        TextInput::make('land_email')->label('Landowners email')->email(),
                        Textarea::make('address')->label('Address')->rows(3)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Social')->schema([
                    Section::make('Social links (menu panel and footer)')->columns(2)->schema([
                        $url('facebook', 'Facebook'), $url('instagram', 'Instagram'), $url('youtube', 'YouTube'),
                        $url('linkedin', 'LinkedIn'), $url('tiktok', 'TikTok'),
                    ]),
                ]),
                Tab::make('Footer')->schema([
                    Section::make('Footer')->schema([
                        TextInput::make('copyright')->label('Copyright line'),
                        Textarea::make('footer_text')->label('Extra footer text')->rows(3),
                    ]),
                ]),
                Tab::make('Analytics & SEO')->schema([
                    Section::make('Tracking IDs')->description('Leave empty to disable. Nothing is loaded without an ID.')->columns(2)->schema([
                        TextInput::make('gtm_id')->label('Google Tag Manager ID')->placeholder('GTM-XXXXXXX'),
                        TextInput::make('ga4_id')->label('Google Analytics 4 ID')->placeholder('G-XXXXXXXXXX'),
                        TextInput::make('meta_pixel_id')->label('Meta (Facebook) Pixel ID'),
                        TextInput::make('clarity_id')->label('Microsoft Clarity ID'),
                    ]),
                    Section::make('Search')->columns(1)->schema([
                        TextInput::make('site_title')->label('Default page title'),
                        TextInput::make('title_suffix')->label('Title ending on every page')->placeholder('| Shanta Holdings')
                            ->helperText('Added after each page title, for example "Gulshan Tower | Shanta Holdings". Leave empty for none.'),
                        Textarea::make('meta_description')->label('Default meta description')->rows(3),
                        $logo('og_default_image', 'Default share image (used when a page has none)')->helperText('1200 x 630 px works best.'),
                        TextInput::make('twitter_handle')->label('X (Twitter) handle')->placeholder('@shantaholdings'),
                        TextInput::make('search_console_tag')->label('Google Search Console verification code')
                            ->helperText('Only the content value of the meta tag.'),
                        TextInput::make('bing_verification')->label('Bing Webmaster verification code')
                            ->helperText('Only the content value of the meta tag.'),
                        Textarea::make('robots_txt')->label('robots.txt')->rows(6)
                            ->placeholder("User-agent: *\nAllow: /\nDisallow: /admin")
                            ->helperText('Leave empty for the safe default (blocks admin, API and preview, points to the sitemap). The Sitemap line is always added.'),
                        TextInput::make('map_api_key')->label('Map API key'),
                    ]),
                ]),
                Tab::make('Theme')->schema([
                    Section::make('Colours')->columns(3)->schema([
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
                    ]),
                    Section::make('Font and logos')->columns(2)->schema([
                        TextInput::make('font_family')->label('Font family name')
                            ->helperText('Avenir is bundled with the site. Another name needs its font file added to the frontend.'),
                        $logo('logo_light', 'Logo (light mode)'),
                        $logo('logo_dark', 'Logo (dark mode)'),
                        $logo('favicon', 'Favicon'),
                        $logo('loader', 'Loader image')->helperText('Shown in the middle of the screen (100 x 100 px) while the site or the next page loads. A GIF, PNG, WebP or SVG with a transparent background works best. Leave empty for the default.'),
                    ]),
                ]),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    protected function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s']),
                ])->sticky()->key('form-actions'),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (self::GROUPS as $group => $keys) {
            foreach ($keys as $key) {
                $value = $data[$key] ?? '';
                if (is_array($value)) {
                    $value = $value[0] ?? '';
                }
                Setting::put($key, (string) $value, $group);
            }
        }

        Notification::make()->title('Settings saved')->success()->send();
    }
}
