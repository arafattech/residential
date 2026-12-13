<?php

namespace App\Admin\Resources\Pages;

use App\Admin\Form\Field;
use Illuminate\Support\Facades\Validator;

/**
 * The few pieces that the home page builder and the CMS page builder share, written once so both behave the same.
 */
class SectionFields
{
    /** Help text every video upload of the old admin had. */
    public const VIDEO_HELP = 'MP4, up to 50 MB. Keep it short (5 to 15 seconds); it plays muted and looped.';

    /**
     * Every section can be switched off without deleting it. Stored as "is_hidden", so older sections
     * (without the key) stay visible.
     */
    public static function inactive(): Field
    {
        return Field::toggle('is_hidden')->label('Hide this section on the website')->default(false)
            ->help('Switch on to hide the section. Its content is kept, switch off again to show it. A page whose sections are all hidden shows “not found”.');
    }

    public static function video(string $name, string $label): Field
    {
        return Field::video($name, $label)->help(self::VIDEO_HELP);
    }

    /** A list that starts with one empty row when its section is added (the old editor did that unless told otherwise). */
    public static function rows(string $name, array $schema): Field
    {
        return Field::repeater($name, $schema)->defaultItems([[]]);
    }

    /**
     * A link to a page of this site (/about-us/our-services) or to another website (https://...). The links that
     * came with the imported pages are site paths, which the plain "url" rule refuses: with it, a page that holds
     * such a link answered "Please fix the highlighted fields." on every save, even when nothing was changed.
     */
    public static function link(string $name = 'url', string $label = 'Link'): Field
    {
        return Field::text($name)->label($label)
            ->help('Site path like /about-us/our-services, or a full https:// address. Empty = no link.')
            ->rule(function (string $attribute, mixed $value, \Closure $fail) {
                $v = trim((string) $value);
                if ($v !== '' && ! str_starts_with($v, '/') && Validator::make(['link' => $v], ['link' => 'url'])->fails()) {
                    $fail('Use a path that starts with / or a full https:// link.');
                }
            });
    }
}
