<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\Redirect;

/**
 * Old address -> new address rules the website follows (301 permanent / 302 temporary).
 * The Redirect model tidies the old address on save (one leading slash, no trailing slash, no query) and clears the
 * website's redirect cache, so nothing of that is done here.
 */
class RedirectResource extends Resource
{
    protected string $model = Redirect::class;

    protected string $icon = 'redirect';

    protected string $group = 'Website';

    protected int $sort = 85;

    protected string $defaultSort = 'updated_at';

    protected string $defaultDirection = 'desc';

    public function columns(): array
    {
        return [
            Column::text('from_path')->label('Old address')->searchable()->sortable(),
            Column::text('to_url')->label('New address')->searchable()->limit(60),
            Column::badge('status_code')->label('Type'),
            Column::toggle('is_active')->label('Active'),
            Column::text('note')->toggleable(hiddenByDefault: true)->limit(40),
            Column::dateTime('updated_at')->label('Updated')->sortable()->toggleable(),
        ];
    }

    public function fields(): array
    {
        return [
            Field::text('from_path')->label('Old address')->required()->max(255)->placeholderText('/old-page')
                ->help('Path on this site that visitors and Google still use, for example /projects/old-name.')
                ->rule(function (string $attribute, mixed $value, \Closure $fail) {
                    if (! str_starts_with(trim((string) $value), '/')) {
                        $fail('Start with a slash, for example /old-page.');
                    }
                })
                ->rule($this->uniqueOldAddress(...)),
            Field::text('to_url')->label('New address')->required()->max(500)->placeholderText('/projects/new-name')
                ->help('A path on this site (/projects/new-name) or a full link (https://...).')
                ->rule(function (string $attribute, mixed $value, \Closure $fail) {
                    $v = trim((string) $value);
                    if (! (str_starts_with($v, '/') || preg_match('#^https?://#i', $v))) {
                        $fail('Use a path that starts with / or a full https:// link.');
                    }
                }),
            Field::select('status_code', [301 => '301 Permanent (recommended)', 302 => '302 Temporary'])->label('Type')->default(301)->required(),
            Field::toggle('is_active')->label('Active')->default(true),
            Field::text('note')->max(255)->full(),
        ];
    }

    /**
     * Two spellings of one path ("/a" and "/a/") are the same address, so uniqueness is checked on the tidied path.
     * (Checking what was typed would let "/a/" through and the database would then refuse it.)
     */
    private function uniqueOldAddress(string $attribute, mixed $value, \Closure $fail): void
    {
        $taken = Redirect::where('from_path', Redirect::normalize((string) $value))
            ->when(request()->route('record'), fn ($q, $id) => $q->whereKeyNot($id))
            ->exists();

        if ($taken) {
            $fail(__('validation.unique', ['attribute' => 'old address']));
        }
    }
}
