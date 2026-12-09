<?php

namespace App\Admin\Resources\Pages;

use App\Admin\Form\Field;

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
        return Field::toggle('is_hidden')->label('Inactive (hide this section on the website)')->default(false)
            ->help('Switch on to hide the section. Its content is kept, switch off again to show it.');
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
}
