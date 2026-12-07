<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Theme tokens, logos, extra settings and the main menu copied from shantaholdings.com. Safe to re-run (only fills what is missing). */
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
                'color_menu_bg' => '#111111',
                'color_light_grey' => '#D7D2CE',
                'font_family' => 'Avenir',
                'logo_light' => 'branding/logo-light.svg',
                'logo_dark' => 'branding/logo-dark.svg',
                'favicon' => '',
            ],
            'footer' => ['footer_text' => ''],
            'seo' => [
                'site_title' => 'Shanta Holdings | setting standards',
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
        $about = $add('About Shanta', null);
        foreach ([
            ['Our Story', '/about-us/our-story'], ['Our Team', '/about-us/our-teams'],
            ['Why Shanta?', '/about-us/why-shanta'], ['Our Businesses', '/about-us/our-businesses'],
            ['Our Clients', '/about-us/our-clients'], ['EHS', '/about-us/ehs'], ['CSR', '/about-us/csr'],
        ] as [$l, $u]) {
            $add($l, $u, $about);
        }
        $projects = $add('Projects', '/projects');
        foreach ([['Ongoing', '/projects?status=ongoing'], ['Upcoming', '/projects?status=upcoming'], ['Completed', '/projects?status=completed']] as [$l, $u]) {
            $add($l, $u, $projects);
        }
        $add('Life At Shanta', '/life-at-shanta');
        $add('Careers', '/career');
        $add('News & Events', '/news-events');
        $contact = $add('Contact Us', null);
        foreach ([['Contact', '/contact/contact-us'], ['Landowners', '/contact/landowners'], ['Clients', '/contact/clients']] as [$l, $u]) {
            $add($l, $u, $contact);
        }
        $add('Privacy Policy', '/privacy-policy');
    }
}
