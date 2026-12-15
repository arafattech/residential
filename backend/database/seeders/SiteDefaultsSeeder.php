<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Theme tokens, logos, extra settings and the starting main menu. Safe to re-run (only fills what is missing). */
class SiteDefaultsSeeder extends Seeder
{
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
                'logo_light' => 'branding/logo-light.svg',
                'logo_dark' => 'branding/logo-dark.svg',
                'favicon' => '',
            ],
            'footer' => ['footer_text' => ''],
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
