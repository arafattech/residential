<?php

namespace App\Filament\Resources\NewsPosts\Schemas;

use App\Filament\Support\ImageFields;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class NewsPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Post')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(500)->columnSpanFull()->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $set, $get, string $operation) {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(190)
                    ->helperText('Web address: /news-events/your-slug'),
                Select::make('kind')->label('Type')->required()->default('news')
                    ->options(['news' => 'News', 'event' => 'Event', 'blog' => 'Blog (not in the News & Events list)']),
                DateTimePicker::make('published_at')->label('Date shown on the post')->default(now())->seconds(false)
                    ->helperText('Newest first in the list. A future date hides the post until then.'),
                Toggle::make('is_published')->label('Published')->default(true)->inline(false),
            ]),
            Section::make('Cover image and text')->schema([
                ImageFields::single('header_image', 'Cover image (landscape works best)', 'news'),
                RichEditor::make('body')->label('Text')
                    ->toolbarButtons(['bold', 'italic', 'h2', 'h3', 'link', 'blockquote', 'bulletList', 'orderedList', 'undo', 'redo'])
                    ->columnSpanFull(),
                ImageFields::many('extras.gallery', 'More photos (shown as a slider under the text)', 'news'),
            ]),
            Section::make('Search engines and sharing')->collapsed()->schema([
                TextInput::make('seo_title')->label('Page title')->maxLength(160)->helperText('Empty = the post title.'),
                Textarea::make('seo_description')->label('Meta description')->rows(3)->maxLength(300)->helperText('Empty = the first part of the text.'),
                ImageFields::single('og_image', 'Social share image', 'news'),
            ]),
        ]);
    }
}
