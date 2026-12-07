<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\ImageFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PageForm
{
    /** Pages whose blocks are in the canonical shape (others are edited in their own phase). */
    private static function isCanonical(mixed $blocks): bool
    {
        if (! is_array($blocks) || $blocks === []) {
            return false;
        }
        $first = reset($blocks);

        return is_array($first) && isset($first['type']) && (isset($first['data']) || array_key_exists('data', $first));
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(255),
                TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)
                    ->helperText('Web address of the page. Changing it breaks existing links.'),
                Toggle::make('is_published')->label('Published')->default(true),
                TextInput::make('type')->disabled()->dehydrated(false),
            ]),
            Section::make('Header')
                ->visible(fn (Get $get) => $get('type') === 'projects_index')
                ->columns(2)
                ->schema([
                    TextInput::make('data.header_title')->label('Heading')->maxLength(160),
                    ImageFields::single('data.header_image', 'Header image', 'pages'),
                ]),
            Section::make('Header')
                ->visible(fn (Get $get) => $get('type') === 'news_index')
                ->schema([
                    TextInput::make('data.subtitle')->label('Line on the right of the heading')->maxLength(120)->helperText('For example Stay updated with us.'),
                ]),
            Section::make('Content')
                ->visible(fn (Get $get) => $get('type') === 'home')
                ->schema([HomeBlocksForm::builder()]),
            Section::make('Content')
                ->visible(fn (Get $get) => in_array($get('type'), ['basic', 'team_index', 'jobs_index'], true) && self::isCanonical($get('blocks')))
                ->schema([CmsBlocksForm::builder()]),
            Section::make('SEO')->columns(1)->collapsed()->schema([
                TextInput::make('seo_title')->maxLength(70)->helperText('Browser tab and search result title.'),
                Textarea::make('seo_description')->rows(3)->maxLength(200),
                ImageFields::single('og_image', 'Share image', 'seo'),
            ]),
        ]);
    }
}
