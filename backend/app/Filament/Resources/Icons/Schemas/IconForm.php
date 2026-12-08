<?php

namespace App\Filament\Resources\Icons\Schemas;

use App\Models\Icon;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class IconForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label')->required()->maxLength(120)->helperText('Shown when picking an amenity.'),
            TextInput::make('key')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(120)
                ->helperText('Internal name, for example custom-pool. Projects refer to the icon by this name, so do not change it for icons already in use.'),

            // Easiest way: upload the .svg file. Its code is read and put into the box below (nothing else is stored).
            FileUpload::make('svg_file')->label('Upload an SVG file')->columnSpanFull()
                ->acceptedFileTypes(['image/svg+xml'])->maxSize(200)
                ->storeFiles(false)->dehydrated(false)->live()
                ->helperText('Choose the .svg file from your computer (up to 200 KB). The code is filled in below by itself. Single-colour line icons look best.')
                ->afterStateUpdated(function ($state, Set $set): void {
                    $file = is_array($state) ? reset($state) : $state;
                    if ($file instanceof TemporaryUploadedFile) {
                        $set('svg', Icon::clean(file_get_contents($file->getRealPath())));
                    }
                }),

            Textarea::make('svg')->label('SVG code')->rows(8)->columnSpanFull()->live(onBlur: true)->required()
                ->rule(fn () => function (string $attribute, $value, \Closure $fail): void {
                    if (! preg_match('/<svg\b.*<\/svg>/is', (string) $value)) {
                        $fail('This is not SVG code. Upload an .svg file above, or paste the code that starts with <svg and ends with </svg>.');
                    }
                })
                ->helperText('Filled in automatically when you upload a file. You can also paste the code here by hand.'),

            Html::make(fn (Get $get) => new HtmlString(
                $get('svg') && preg_match('/<svg\b/i', (string) $get('svg'))
                    ? '<div style="display:flex;align-items:center;gap:16px"><span style="font-size:.85rem;opacity:.7">Preview</span><div style="width:56px;height:56px;padding:8px;border:1px solid rgba(128,128,128,.4);border-radius:8px;color:#111;background:#fff">'
                        .preg_replace('/<svg\b/i', '<svg style="width:100%;height:100%"', Icon::clean((string) $get('svg')), 1).'</div></div>'
                    : '<span style="font-size:.85rem;opacity:.6">The icon preview shows here.</span>'
            ))->columnSpanFull(),
        ]);
    }
}
