<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/**
 * Web-address ("slug") fields. The address is made from the name or title while a record is being created,
 * and keeps following it until the person edits the address by hand. After that it is never touched.
 * Editing an existing record never changes the address by itself (that would break links).
 */
class Slug
{
    /** Add to the name / title field: fills the slug field as the person types (on leaving the field). */
    public static function from(TextInput $input, string $slugField = 'slug'): TextInput
    {
        return $input->live(onBlur: true)->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation) use ($slugField): void {
            if ($operation !== 'create') {
                return;
            }
            $current = (string) $get($slugField);
            // still the automatic one (empty, or what the old name would have made): keep it in step
            if ($current === '' || $current === Str::slug((string) $old)) {
                $set($slugField, Str::slug((string) $state));
            }
        });
    }

    /** The slug field itself: editable, tidied on leaving the field ("My Page" becomes "my-page"). */
    public static function field(int $max = 190, ?string $help = null, string $name = 'slug'): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->alphaDash()
            ->unique(ignoreRecord: true)
            ->maxLength($max)
            ->live(onBlur: true)
            ->afterStateUpdated(fn (Set $set, ?string $state) => $set($name, Str::slug((string) $state)))
            ->helperText(($help ? $help.' ' : '').'Made from the name automatically; you can change it. Letters, numbers and dashes only.');
    }
}
