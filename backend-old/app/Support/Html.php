<?php

namespace App\Support;

/** Rich text from the admin editor (and the old CMS) is cleaned before it is sent to the website. */
class Html
{
    private const ALLOWED = '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><h5><hr><a><blockquote>';

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        // plain text (no tags): keep line breaks as paragraphs
        if ($html === strip_tags($html)) {
            $paras = array_filter(array_map('trim', preg_split('/\R{1,}/', $html)));

            return implode('', array_map(fn ($p) => '<p>'.e($p).'</p>', $paras));
        }
        $html = strip_tags($html, self::ALLOWED);
        // drop every attribute except a safe href on links
        $html = preg_replace_callback('#<(\w+)([^>]*)>#', function ($m) {
            $tag = strtolower($m[1]);
            if ($tag === 'a' && preg_match('/href\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $m[2], $h)) {
                $url = html_entity_decode($h[2] !== '' ? $h[2] : ($h[3] ?? ''));
                if (preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $url)) {
                    $ext = str_starts_with($url, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '';

                    return '<a href="'.e($url).'"'.$ext.'>';
                }

                return '<a>';
            }

            return '<'.$tag.'>';
        }, $html);
        // a <br> at the very start of a paragraph (or its bold heading) only adds blank space
        $html = preg_replace('#<p>((?:<b>|<strong>)?)(?:\s|<br>)+#i', '<p>$1', $html);
        // empty paragraphs and stray <br> at the edges
        $html = preg_replace('#<p>(\s|<br>|&nbsp;)*</p>#i', '', $html);

        return trim($html);
    }

    /** Plain text from rich text (for meta descriptions). */
    public static function text(?string $html): string
    {
        // a space at the end of each block, so "<p>Source: X</p><p>Date: Y</p>" does not become "XDate"
        $spaced = preg_replace('#</(p|div|li|h[1-6]|tr|blockquote)>|<br\s*/?>#i', ' $0', (string) $html);

        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($spaced))));
    }
}
