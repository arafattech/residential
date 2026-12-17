<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Theme tokens, logos, footer and contact lines, extra settings and the starting main menu. Safe to re-run (only fills what is missing). */
class SiteDefaultsSeeder extends Seeder
{
    /**
     * Default logos, favicon and loader image: setting key => file name in database/seeders/assets/branding/ (kept in git).
     * Seeding copies the file to branding/ on the public disk (storage/app/public, which git ignores) and sets the setting,
     * so a new database and a new server get them without copying any image by hand.
     */
    private const LOGOS = [
        'logo_light' => 'logo-light.png',
        'logo_dark' => 'logo-dark.png',
        'favicon' => 'favicon.png',
        'loader' => 'loader.png', // the Pilestone mark on a transparent background, shown at 100 x 100 px while pages load
    ];

    public function run(): void
    {
        $defaults = [
            'theme' => [
                'color_bg_light' => '#FFFAF4',
                'color_bg_dark' => '#212121',
                'color_text' => '#3C3C3B',
                'color_text_dark' => '#FFFFFF',
                'color_accent' => '#8E8A1F',
                'color_accent_alt' => '#978C21',
                'color_footer_bg' => '#F3EBDD',
                'color_footer_bg_dark' => '#5F613A',
                'color_filter_bar' => '#75716D',
                'color_amenities_bg' => '#D5DED4',
                'color_menu_bg' => '#15171B',
                'color_light_grey' => '#D7D2CE',
                'font_family' => 'Avenir',
            ],
            // what the footer shows: contact lines and address (left / right) and the copyright line; all editable in Admin > Site settings
            'contact' => [
                'site_name' => 'Pilestone',
                'hotline' => '+880 1323-232320',
                'sales_phone' => '+8801944825858',
                'whatsapp' => '8801323232320',
                'email' => 'pilestone21@gmail.com',
                'land_email' => 'pilestone21@gmail.com',
                'address' => 'House 19, Road 1, Block C, Banasree, Dhaka 1219',
            ],
            'footer' => [
                'copyright' => '© Pilestone Engineering & Construction. All Rights Reserved.',
                'footer_text' => '',
            ],
            'seo' => [
                'site_title' => 'Pilestone | Engineering & Construction in Bangladesh',
                'meta_description' => '',
                'search_console_tag' => '',
                'map_api_key' => '',
            ],
        ];
        foreach ($defaults as $group => $items) {
            foreach ($items as $key => $value) {
                Setting::firstOrCreate(['key' => $key], ['group' => $group, 'value' => $value]);
            }
        }

        // a logo (or the loader image) that is empty, or whose file is not on the disk (an earlier version of this seeder wrote
        // branding/logo-*.svg, which never existed), gets the default; one the admin uploaded is never touched
        $disk = Storage::disk('public');
        foreach (self::LOGOS as $key => $file) {
            $source = __DIR__.'/assets/branding/'.$file;
            $current = (string) Setting::query()->where('key', $key)->value('value');
            if (! is_file($source) || ($current !== '' && $disk->exists($current))) {
                continue;
            }
            $path = 'branding/'.$file;
            if (! $disk->exists($path)) {
                $disk->put($path, file_get_contents($source));
            }
            Setting::put($key, $path, 'theme');
        }

        if (MenuItem::query()->exists()) {
            return;
        }

        $order = 0;
        $add = function (string $label, ?string $url, ?MenuItem $parent = null) use (&$order): MenuItem {
            return MenuItem::create([
                'menu' => 'main', 'label' => $label, 'url' => $url,
                'parent_id' => $parent?->id, 'sort_order' => ++$order,
            ]);
        };

        $add('Home', '/');
        $about = $add('About Pilestone', null);
        foreach ([
            ['Who We Are', '/about-us/our-story'], ['Our Services', '/about-us/our-services'],
            ['Our Equipment', '/about-us/our-equipment'], ['Our Team', '/about-us/our-teams'],
            ['Our Clients', '/about-us/our-clients'],
        ] as [$l, $u]) {
            $add($l, $u, $about);
        }
        $projects = $add('Projects', '/projects');
        foreach ([['Ongoing', '/projects/ongoing'], ['Upcoming', '/projects/upcoming'], ['Completed', '/projects/completed']] as [$l, $u]) {
            $add($l, $u, $projects);
        }
        $add('Careers', '/career');
        $add('News & Events', '/news-events');
        $add('Contact Us', '/contact/contact-us');
        $add('Privacy Policy', '/privacy-policy');
    }
}
