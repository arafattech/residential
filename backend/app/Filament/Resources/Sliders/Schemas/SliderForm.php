<?php

namespace App\Filament\Resources\Sliders\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SliderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Slider')->columns(2)->columnSpanFull()->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('key')
                        ->label('Key (used by the website)')
                        ->helperText('Lowercase, no spaces. Example: home-hero')
                        ->required()
                        ->alphaDash()
                        ->unique(ignoreRecord: true)
                        ->maxLength(80),
                    Textarea::make('description')->rows(2)->columnSpanFull(),
                    Toggle::make('is_active')->label('Active')->default(true),
                ]),
                Section::make('Slides')->description('Drag the handle to reorder. Turn a slide off to hide it without deleting.')->columnSpanFull()->schema([
                    Repeater::make('slides')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->collapsible()
                        ->cloneable()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?: 'Slide')
                        ->defaultItems(0)
                        ->addActionLabel('Add slide')
                        ->columns(2)
                        ->schema([
                            TextInput::make('title')->maxLength(200),
                            TextInput::make('subtitle')->maxLength(200),
                            Textarea::make('body')->rows(2)->columnSpanFull(),
                            FileUpload::make('image')
                                ->image()
                                ->disk('public')->directory('sliders')->visibility('public')
                                ->imageEditor()
                                ->columnSpanFull(),
                            TextInput::make('image_alt')->label('Image description (alt text, for SEO)')->maxLength(200),
                            TextInput::make('link_label')->label('Button text')->maxLength(80),
                            TextInput::make('link_url')->label('Button link')->maxLength(500),
                            Toggle::make('is_active')->label('Show')->default(true),
                        ]),
                ]),
            ]);
    }
}
