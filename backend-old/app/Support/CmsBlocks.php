<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Blocks of the "About" pages. The importer stores the old CMS blocks as [{type, value}];
 * the admin and API use [{id, type, data}]. Types: banner, story, columns, logo_rationale, vision_mission, values,
 * intro, cards, firsts, tiles, logos, statement, grid_text, text_image, text_float, richtext, heading, team, full_image.
 */
class CmsBlocks
{
    /** Old block types this converter understands. */
    public const KNOWN = [
        'basicpage_banner', 'image_text_with_overflow_section', 'two_column_title_text', 'image_rich_text_with_logo', 'floating_card_slider',
        'floated_image_title', 'image_with_collapsible_list', 'title_description_block', 'why_shanta_card', 'floating_image_slider',
        'business_list', 'work_portfolio', 'full_width_text', 'image_grid_with_text', 'text_with_one_sided_image',
        'richtext_with_floating_image', 'richtext_block', 'animated_heading', 'team_members', 'full_width_image', 'info_slider', 'contact_us', 'general_contact_form', 'land_owners_contact_form', 'client_contact_form', 'find_us',
    ];

    /** True when every block can be converted (pages with unknown blocks are left untouched). */
    public static function canConvert(?array $blocks): bool
    {
        foreach ($blocks ?? [] as $b) {
            if (isset($b['data'])) {
                continue;
            }
            if (! in_array($b['type'] ?? '', self::KNOWN, true)) {
                return false;
            }
        }

        return true;
    }

    public static function canonicalize(?array $blocks): array
    {
        $out = [];
        $hasVisionCards = collect($blocks)->contains(fn ($b) => ($b['type'] ?? '') === 'floating_card_slider');
        foreach ($blocks ?? [] as $b) {
            if (isset($b['data'], $b['type'])) {
                $out[] = $b;

                continue;
            }
            $v = $b['value'] ?? [];
            $new = match ($b['type'] ?? '') {
                'basicpage_banner' => ['banner', ['title' => self::line($v['title'] ?? ''), 'image' => $v['image'] ?? null]],
                'image_text_with_overflow_section' => ['story', ['title' => $v['title'] ?? '', 'text' => $v['text'] ?? '', 'image' => $v['image'] ?? null]],
                'two_column_title_text' => ['columns', ['title' => $v['title'] ?? '', 'left' => $v['left_text'] ?? '', 'right' => $v['right_text'] ?? '']],
                'image_rich_text_with_logo' => ['logo_rationale', ['text' => $v['text'] ?? '', 'image' => $v['image'] ?? null]],
                'floating_card_slider' => ['vision_mission', ['items' => collect($v)->map(fn ($c) => ['title' => $c['title'] ?? '', 'text' => $c['text'] ?? '', 'image' => $c['image'] ?? null])->values()->all()]],
                // older duplicate of the vision/mission cards; skipped when the card slider exists
                'floated_image_title' => $hasVisionCards ? null : ['vision_mission', ['items' => [['title' => $v['title'] ?? '', 'text' => $v['text'] ?? '', 'image' => $v['image'] ?? null]]]],
                'image_with_collapsible_list' => ['values', ['title' => $v['title'] ?? '', 'text' => $v['text'] ?? '', 'image' => $v['image'] ?? null,
                    'items' => collect($v['list'] ?? [])->map(fn ($i) => ['title' => $i['title'] ?? '', 'text' => $i['text'] ?? ''])->values()->all()]],
                'title_description_block' => ['intro', ['title' => $v['title'] ?? '', 'text' => $v['description'] ?? '']],
                'why_shanta_card' => ['cards', ['items' => collect($v['cards'] ?? [])->map(fn ($c) => ['title' => $c['title'] ?? '', 'text' => $c['description'] ?? '', 'image' => $c['image'] ?? null])->values()->all()]],
                'floating_image_slider' => ['firsts', ['title' => $v['title'] ?? '', 'slides' => collect($v['slides'] ?? [])->map(fn ($s) => [
                    'headline' => $s['title'] ?? '', 'place' => $s['subtitle'] ?? '', 'name' => $s['image_title'] ?? '',
                    'image' => $s['image'] ?? null, 'left_image' => $s['left_image'] ?? null, 'right_image' => $s['right_image'] ?? null,
                ])->values()->all()]],
                'business_list' => ['tiles', ['title' => $v['title'] ?? '', 'columns' => (int) ($v['settings']['column'] ?? 4), 'items' => collect($v['items'] ?? [])->map(fn ($i) => [
                    'title' => $i['title'] ?? '', 'text' => $i['description'] ?? '', 'image' => $i['image'] ?? null,
                    'links' => collect($i['cta'] ?? [])->map(fn ($c) => ['label' => $c['label'] ?? '', 'url' => $c['link']['link'] ?? ''])->filter(fn ($l) => $l['label'])->values()->all(),
                ])->values()->all()]],
                'work_portfolio' => ['logos', ['title' => $v['title'] ?? '', 'text' => $v['description'] ?? '', 'images' => $v['brand_images'] ?? []]],
                'full_width_text' => ['statement', ['text' => $v['text'] ?? '', 'cta_label' => $v['cta']['label'] ?? '', 'cta_url' => self::internalUrl($v['cta']['link']['link'] ?? '')]],
                'contact_us' => ['contact_hero', ['title' => $v['title'] ?? '', 'image' => $v['image'] ?? null, 'links' => collect($v['page_links'] ?? [])->map(fn ($l) => [
                    'title' => $l['title'] ?? '', 'brief' => $l['brief'] ?? '', 'url' => self::internalUrl($l['detail_url'] ?? ''),
                ])->values()->all()]],
                'general_contact_form' => ['form', ['title' => $v['title'] ?? '', 'form' => 'contact', 'show_details' => true]],
                'land_owners_contact_form' => ['form', ['title' => $v['title'] ?? '', 'form' => 'landowners', 'show_details' => false]],
                'client_contact_form' => ['form', ['title' => $v['title'] ?? '', 'form' => 'clients', 'show_details' => false]],
                'find_us' => ['map', ['title' => $v['title'] ?? '', 'lat' => (float) ($v['lat'] ?? 0), 'lng' => (float) ($v['lng'] ?? 0)]],
                'info_slider' => ['testimonials', ['items' => collect($v['slides'] ?? [])->map(fn ($s) => ['name' => $s['title'] ?? '', 'quote' => $s['description'] ?? '', 'image' => $s['image'] ?? null])->values()->all()]],
                'image_grid_with_text' => ['grid_text', ['text' => $v['text'] ?? '', 'images' => $v['images'] ?? []]],
                'text_with_one_sided_image' => ['text_image', ['text' => $v['text'] ?? '', 'image' => $v['image'] ?? null, 'image_right' => (bool) ($v['image_right'] ?? true)]],
                'richtext_with_floating_image' => ['text_float', ['text' => $v['text'] ?? '', 'image' => $v['image'] ?? null, 'floating_image' => $v['floating_image'] ?? null]],
                'richtext_block' => ['richtext', ['text' => $v['text'] ?? '']],
                'animated_heading' => ['heading', ['text' => HomeBlocks::headingMarkup((string) ($v['title'] ?? ''))]],
                'team_members' => ['team', ['title' => $v['title'] ?? '', 'group' => self::groupOf($v), 'dimmed' => (bool) ($v['dimmed_background'] ?? false)]],
                'full_width_image' => ['full_image', ['title' => $v['title'] ?? '', 'image' => $v['image'] ?? null]],
                default => null,
            };
            if ($new) {
                $out[] = ['id' => (string) Str::uuid(), 'type' => $new[0], 'data' => $new[1]];
            }
        }

        return $out;
    }

    /** "Environment,   Health  &  Safety" -> single spaces. */
    private static function line(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private static function groupOf(array $v): string
    {
        $t = Str::lower($v['title'] ?? '');

        return str_contains($t, 'board') ? 'board' : 'senior';
    }

    /** Links from the old CMS look like /career/ ; keep them as site paths without the trailing slash. */
    private static function internalUrl(?string $url): string
    {
        $url = trim((string) $url);

        return $url === '/' ? '/' : rtrim($url, '/');
    }
}
