<?php

namespace App\Support;

/**
 * Project pages are built from "sections" (blocks). Older project data kept the blocks of its source CMS as they were,
 * with different key names per layout. This turns them into ONE canonical shape that both the admin form
 * and the API use. Canonical block types:
 *
 *   banner    {title?, subtitle?, brief?, image, small_image?, floating_image?, small_image_text?, floating_image_text?}
 *   overview  {title, text?, image?, stats:[{title,subtitle}], facts:[{title,subtitle}]}
 *   text_block{text}
 *   amenities {title, subtitle?, image?, slider:[image], items:[{icon,text}]}
 *   gallery   {title, images:[image]}
 *   video     {items:[{url, thumbnail?}], button_label?, button_url?}
 *   vr        {title, image?, button_label?, button_url?}
 *   location  {title, subtitle?, name?, image?, button_label?, button_url?}
 *   contact_form {title, subtitle?}
 *
 * Stored as [{id, type, data}]. Idempotent: already canonical blocks pass through unchanged.
 */
class ProjectSections
{
    public const TYPES = ['banner', 'overview', 'text_block', 'amenities', 'gallery', 'video', 'vr', 'location', 'contact_form'];

    /** @param  array<int, array<string, mixed>>|null  $sections */
    public static function canonicalize(?array $sections): array
    {
        $out = [];
        foreach (array_values($sections ?? []) as $i => $s) {
            $type = $s['type'] ?? null;
            $v = $s['data'] ?? $s['value'] ?? [];
            if (! is_string($type) || ! is_array($v)) {
                continue;
            }
            [$type, $data] = self::convert($type, $v);
            $out[] = ['id' => $s['id'] ?? self::uuid($i), 'type' => $type, 'data' => $data];
        }

        return $out;
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private static function convert(string $type, array $v): array
    {
        $clean = fn (array $a) => array_filter($a, fn ($x) => $x !== null && $x !== '' && $x !== []);

        switch ($type) {
            case 'banner':
                if (array_key_exists('banner_image', $v)) {
                    $v = [
                        'title' => $v['title'] ?? null, 'subtitle' => self::text($v['subtitle'] ?? null), 'brief' => self::text($v['brief'] ?? null),
                        'image' => $v['banner_image'] ?? null, 'small_image' => $v['banner_small_image'] ?? null,
                        'floating_image' => $v['banner_floating_image'] ?? null,
                        'small_image_text' => $v['banner_small_image_text'] ?? null, 'floating_image_text' => $v['banner_floating_image_text'] ?? null,
                    ];
                }

                foreach (['subtitle', 'brief'] as $k) {
                    $v[$k] = self::text(isset($v[$k]) ? (string) $v[$k] : null);
                }

                return ['banner', $clean($v)];

            case 'overview':
                if (array_key_exists('overviewData', $v) || array_key_exists('overview_image', $v) || array_key_exists('statistics', $v)) {
                    $v = [
                        'title' => $v['title'] ?? 'At A Glance', 'text' => $v['overview_text'] ?? null,
                        'image' => $v['overview_image'] ?? $v['image'] ?? null,
                        'stats' => $v['statistics'] ?? [], 'facts' => $v['overviewData'] ?? [],
                    ];
                }

                return ['overview', $clean($v) + ['stats' => [], 'facts' => []]];

            case 'tagline':
            case 'text_block':
                return ['text_block', ['text' => self::text($v['text'] ?? '')]];

            case 'features_amineties':
            case 'amenities':
                if (array_key_exists('amenities', $v)) {
                    $v = ['title' => $v['title'] ?? 'Features & Amenities', 'subtitle' => $v['subtitle'] ?? null, 'image' => $v['image'] ?? null, 'slider' => $v['slider'] ?? [], 'items' => $v['amenities']];
                }
                $v['title'] = trim(preg_replace('/\s+/', ' ', (string) ($v['title'] ?? 'Features & Amenities')));

                return ['amenities', $clean($v) + ['slider' => [], 'items' => []]];

            case 'gallery_section':
            case 'gallary_slider':
            case 'gallery':
                $g = is_array($v['gallery'] ?? null) ? $v['gallery'] : $v;

                return ['gallery', ['title' => $g['title'] ?? 'Gallery', 'images' => array_values($g['images'] ?? [])]];

            case 'video_block':
            case 'video_and_vr_block':
            case 'video':
                if (array_key_exists('items', $v)) {
                    return ['video', $clean($v) + ['items' => []]];
                }
                $items = [];
                foreach ($v['video'] ?? [] as $vid) {
                    $val = $vid['value'] ?? [];
                    if (! empty($val['link'])) {
                        $items[] = array_filter(['url' => $val['link'], 'thumbnail' => $val['thumbnail'] ?? null]);
                    }
                }

                return ['video', $clean(['items' => $items, 'button_label' => $v['link']['label'] ?? null, 'button_url' => $v['link']['link']['link'] ?? null])];

            case 'vr_block':
            case 'vr':
                if (array_key_exists('cta', $v)) {
                    $v = ['title' => $v['title'] ?? '', 'image' => $v['image'] ?? null, 'button_label' => $v['cta']['label'] ?? null, 'button_url' => $v['cta']['link']['link'] ?? null];
                }

                return ['vr', $clean($v)];

            case 'location':
                if (array_key_exists('cta', $v)) {
                    $v = [
                        'title' => $v['title'] ?? 'Project Location', 'subtitle' => $v['subtitle'] ?? null, 'name' => $v['location'] ?? null,
                        'image' => $v['image'] ?? null, 'button_label' => $v['cta']['label'] ?? null, 'button_url' => $v['cta']['link']['link'] ?? null,
                    ];
                }

                return ['location', $clean($v)];

            case 'contact_form':
                return ['contact_form', $clean(['title' => $v['title'] ?? 'Interested?', 'subtitle' => $v['subtitle'] ?? null])];
        }

        return [$type, $v];
    }

    /** Rich text from the old CMS -> plain text. */
    public static function text(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }
        $t = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>'], "\n", $html)), ENT_QUOTES | ENT_HTML5);

        $t = trim(preg_replace("/[ \t]+/", ' ', $t));

        return preg_match('/[\p{L}\p{N}]/u', $t) ? $t : '';
    }

    private static function uuid(int $i): string
    {
        return sprintf('00000000-0000-4000-8000-%012d', $i + 1);
    }
}
