<?php

namespace App\Admin\Form;

use App\Admin\Access;
use App\Support\Html;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Everything that turns a list of Fields into data and back, in one place:
 *
 *   defaults()  the values of a new record
 *   hydrate()   a stored record -> the values the form shows        (storage shape -> form shape)
 *   dehydrate() what the browser posted -> what is saved           (form shape -> storage shape)
 *   rules()     the Laravel validation rules for what was posted
 *
 * Form shape: images are plain paths, toggles are booleans, repeaters and builders are lists.
 * Storage shape: images are {path}, builders are [{id, type, data}] ... exactly what the website API reads.
 */
class Schema
{
    /** The name="" of an input. A dotted field name (data.title) becomes brackets (data[title]). */
    public static function inputName(string $prefix, string $name): string
    {
        $parts = explode('.', $name);
        $first = array_shift($parts);
        $s = $prefix === '' ? $first : $prefix.'['.$first.']';
        foreach ($parts as $p) {
            $s .= '['.$p.']';
        }

        return $s;
    }

    /** The dotted path validation errors use for a field. */
    public static function errorKey(string $keyPrefix, string $name): string
    {
        return $keyPrefix === '' ? $name : $keyPrefix.'.'.$name;
    }

    /**
     * The data fields (no layout blocks) that are part of the form for this record, taken out of sections and tabs.
     * With $input (what was posted) a field that the form hid with showWhen() is left out too, so it is neither
     * checked nor saved, like a hidden field in the old admin.
     *
     * @param  list<Field>  $fields
     * @param  array<string, mixed>|null  $input
     * @return list<Field>
     */
    public static function dataFields(array $fields, ?Model $record, string $operation, ?array $input = null): array
    {
        $out = [];
        foreach ($fields as $f) {
            if (! $f->isVisible($record, $operation)) {
                continue;
            }
            if ($input !== null && $f->showWhen !== null && ! in_array((string) Arr::get($input, $f->showWhen[0], ''), $f->showWhen[1], true)) {
                continue;
            }
            if ($f->isLayout()) {
                array_push($out, ...self::dataFields($f->children, $record, $operation, $input));

                continue;
            }
            $out[] = $f;
        }

        return $out;
    }

    // ---- storage -> form ----------------------------------------------------------------------------------------

    /**
     * @param  list<Field>  $fields
     * @return array<string, mixed>
     */
    public static function defaults(array $fields, string $operation = 'create'): array
    {
        $values = [];
        foreach (self::dataFields($fields, null, $operation) as $f) {
            if ($f->isDisplayOnly()) {
                continue;
            }
            Arr::set($values, $f->name, self::formDefault($f, $operation));
        }

        return $values;
    }

    private static function formDefault(Field $f, string $operation): mixed
    {
        $d = $f->defaultValue($operation);

        return match ($f->type) {
            'toggle' => (bool) $d,
            'images', 'repeater', 'builder', 'permissions' => is_array($d) ? array_values($d) : [],
            'select' => $f->get('multiple') ? (array) ($d ?? []) : $d,
            default => $d,
        };
    }

    /**
     * @param  list<Field>  $fields
     * @param  Model|array<string, mixed>  $source
     * @return array<string, mixed>
     */
    public static function hydrate(array $fields, Model|array $source, string $operation = 'edit'): array
    {
        $values = [];
        $record = $source instanceof Model ? $source : null;
        foreach (self::dataFields($fields, $record, $operation) as $f) {
            if ($f->isDisplayOnly()) {
                continue;
            }
            $stateUsing = $f->get('stateUsing');
            $raw = $stateUsing ? $stateUsing($source) : data_get($source, $f->name);
            Arr::set($values, $f->name, self::fromStorage($f, $raw));
        }

        return $values;
    }

    public static function imagePath(mixed $v): ?string
    {
        if (is_array($v)) {
            return isset($v['path']) && is_string($v['path']) && $v['path'] !== '' ? $v['path'] : null;
        }

        return is_string($v) && $v !== '' ? $v : null;
    }

    private static function fromStorage(Field $f, mixed $raw): mixed
    {
        return match ($f->type) {
            'image' => self::imagePath($raw),
            'images' => collect(is_array($raw) ? $raw : [])->map(fn ($x) => self::imagePath($x))->filter()->values()->all(),
            'toggle' => (bool) $raw,
            'date' => $raw ? Carbon::parse($raw)->format('Y-m-d') : null,
            'datetime' => $raw ? Carbon::parse($raw)->format('Y-m-d\TH:i') : null,
            'select' => $f->get('multiple') ? array_map('strval', array_values((array) $raw)) : ($raw === null ? null : (string) $raw),
            'permissions' => array_map('strval', array_values((array) $raw)),
            'repeater' => collect(is_array($raw) ? $raw : [])->map(
                fn ($item) => $f->get('simple') ? [$f->children[0]->name => $item] : self::hydrate($f->children, is_array($item) ? $item : [])
            )->values()->all(),
            'builder' => self::hydrateBuilder($f, $raw),
            default => $raw,
        };
    }

    private static function hydrateBuilder(Field $f, mixed $raw): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $item) {
            $block = self::block($f, $item['type'] ?? null);
            if (! $block) {
                continue; // a block type this form no longer knows is dropped, like the old editor did
            }
            $out[] = [
                'id' => $item['id'] ?? null,
                'type' => $block->type,
                'data' => self::hydrate($block->schema, is_array($item['data'] ?? null) ? $item['data'] : []),
            ];
        }

        return $out;
    }

    public static function block(Field $builder, ?string $type): ?Block
    {
        foreach ($builder->get('blocks', []) as $b) {
            if ($b->type === $type) {
                return $b;
            }
        }

        return null;
    }

    // ---- form -> storage ----------------------------------------------------------------------------------------

    /**
     * What to save for the posted input. Keys are field names (a dotted name stays dotted: see Writer::fill()).
     *
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function dehydrate(array $fields, array $input, ?Model $record, string $operation): array
    {
        $out = [];
        foreach (self::dataFields($fields, $record, $operation, $input) as $f) {
            if ($f->readonly || $f->virtual || $f->isDisplayOnly()) {
                continue;
            }
            $value = self::toStorage($f, Arr::get($input, $f->name));
            if ($value === null && $operation === 'create' && $f->get('autoFill')) {
                $value = self::autoFilled($f->get('autoFill'), $input, $f->max);
            }
            $out[$f->name] = $f->type === 'datetime' ? self::keepStoredSeconds($value, $record ? data_get($record, $f->name) : null) : $value;
        }

        return $out;
    }

    /**
     * The text of a field with Field::autoFill(): the template with every {field} replaced by what was posted for it,
     * cut to the length of the field. Null while a {field} of the template is empty (then there is nothing to make).
     *
     * @param  array<string, mixed>  $input
     */
    public static function autoFilled(string $template, array $input, ?int $max = null): ?string
    {
        $missing = false;
        $text = preg_replace_callback('/\{([^{}]+)\}/', function (array $m) use ($input, &$missing): string {
            $value = Arr::get($input, $m[1]);
            $value = is_scalar($value) ? trim((string) $value) : '';
            $missing = $missing || $value === '';

            return $value;
        }, $template);

        return $missing ? null : ($max ? rtrim(mb_substr($text, 0, $max)) : $text);
    }

    /** The template of a field with autoFill() for the browser: each {field} is the name="" of that input. */
    public static function autoFillTemplate(Field $field, string $prefix): ?string
    {
        $template = $field->get('autoFill');

        return is_string($template)
            ? preg_replace_callback('/\{([^{}]+)\}/', fn (array $m) => '{'.self::inputName($prefix, $m[1]).'}', $template)
            : null;
    }

    /**
     * The date-time input has no seconds. When the posted minute is the minute already stored, the stored value
     * (with its seconds) stays, so a save that does not touch the date never moves it by up to a minute.
     */
    private static function keepStoredSeconds(?string $posted, mixed $stored): ?string
    {
        if ($posted === null || blank($stored)) {
            return $posted;
        }
        try {
            $current = Carbon::parse($stored);

            return Carbon::parse($posted)->format('Y-m-d H:i') === $current->format('Y-m-d H:i') ? $current->format('Y-m-d H:i:s') : $posted;
        } catch (\Throwable) {
            return $posted; // not a date: validation reports it
        }
    }

    private static function toStorage(Field $f, mixed $v): mixed
    {
        switch ($f->type) {
            case 'toggle':
                return filter_var($v, FILTER_VALIDATE_BOOLEAN);
            case 'number':
                if (is_numeric($v)) {
                    return $v + 0;
                }

                return is_scalar($f->default) ? $f->default : null;
            case 'select':
                if ($f->get('multiple')) {
                    return array_values(array_filter((array) $v, fn ($x) => $x !== '' && $x !== null));
                }
                if ($v === '' || $v === null) {
                    return null;
                }
                $keys = array_keys($f->optionList());

                return ($keys && is_int($keys[0]) && is_numeric($v)) ? (int) $v : $v;
            case 'permissions':
                return Access::normalize((array) $v);
            case 'rich':
                $html = Html::clean(is_string($v) ? $v : '');

                return $html === '' ? null : $html;
            case 'image':
                $p = self::imagePath($v);

                return $p ? ['path' => $p] : null;
            case 'images':
                return collect(is_array($v) ? $v : [])->map(fn ($x) => self::imagePath($x))->filter()->map(fn ($p) => ['path' => $p])->values()->all();
            case 'repeater':
                $items = [];
                foreach (is_array($v) ? $v : [] as $item) {
                    $item = is_array($item) ? $item : [];
                    if ($f->get('simple')) {
                        $word = trim((string) ($item[$f->children[0]->name] ?? ''));
                        if ($word !== '') {
                            $items[] = $word;
                        }

                        continue;
                    }
                    $items[] = self::dehydrate($f->children, $item, null, 'edit');
                }

                return $items;
            case 'builder':
                $blocks = [];
                foreach (is_array($v) ? $v : [] as $item) {
                    $block = self::block($f, is_array($item) ? ($item['type'] ?? null) : null);
                    if (! $block) {
                        continue;
                    }
                    $blocks[] = [
                        'id' => filled($item['id'] ?? null) ? (string) $item['id'] : (string) Str::uuid(),
                        'type' => $block->type,
                        'data' => self::dehydrate($block->schema, is_array($item['data'] ?? null) ? $item['data'] : [], null, 'edit'),
                    ];
                }

                return $blocks;
            default: // text, textarea, date, datetime, video, file, color, hidden
                if (is_array($v)) {
                    return null;
                }

                return ($v === null || $v === '') ? null : (string) $v;
        }
    }

    // ---- validation ---------------------------------------------------------------------------------------------

    /**
     * Rules for what was posted. Repeater items and builder blocks are checked one by one (a block is checked with the
     * rules of its own type), so every error lands on the right field.
     *
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $input
     * @return array{0: array<string, list<mixed>>, 1: array<string, string>} rules, attribute names
     */
    public static function rules(array $fields, array $input, Model $model, ?Model $record, string $operation, string $prefix = ''): array
    {
        $rules = [];
        $names = [];
        foreach (self::dataFields($fields, $record, $operation, $input) as $f) {
            if ($f->readonly || $f->virtual || $f->isDisplayOnly()) {
                continue;
            }
            $key = self::errorKey($prefix, $f->name);
            $names[$key] = Str::lower($f->labelText());
            $rules[$key] = self::fieldRules($f, $model, $record);

            if ($f->type === 'select' && $f->get('multiple')) {
                $rules[$key.'.*'] = [Rule::in(array_map('strval', array_keys($f->optionList())))];
            }
            if ($f->type === 'images') {
                $rules[$key.'.*'] = ['string', self::pathRule()];
            }
            if ($f->type === 'permissions') {
                $rules[$key.'.*'] = [Rule::in(Access::names())];
            }

            if ($f->type === 'repeater') {
                foreach ((array) Arr::get($input, $f->name, []) as $i => $item) {
                    [$r, $n] = self::rules($f->children, is_array($item) ? $item : [], $model, null, 'edit', $key.'.'.$i);
                    $rules += $r;
                    $names += $n;
                }
                foreach ($f->children as $child) {
                    if ($child->distinct) {
                        $rules[$key.'.*.'.$child->name][] = 'distinct';
                    }
                }
            }
            if ($f->type === 'builder') {
                foreach ((array) Arr::get($input, $f->name, []) as $i => $item) {
                    $block = self::block($f, is_array($item) ? ($item['type'] ?? null) : null);
                    if (! $block) {
                        continue;
                    }
                    [$r, $n] = self::rules($block->schema, is_array($item['data'] ?? null) ? $item['data'] : [], $model, null, 'edit', $key.'.'.$i.'.data');
                    $rules += $r;
                    $names += $n;
                }
            }
        }

        return [$rules, $names];
    }

    /** @return list<mixed> */
    private static function fieldRules(Field $f, Model $model, ?Model $record): array
    {
        $r = [$f->required ? 'required' : 'nullable'];

        switch ($f->type) {
            case 'text':
                $r[] = 'string';
                match ($f->get('inputType')) {
                    'email' => $r[] = 'email',
                    'url' => $r[] = 'url',
                    'tel' => $r[] = 'regex:/^[0-9\s\-\+\(\)]*$/',
                    default => null,
                };
                if ($f->max) {
                    $r[] = 'max:'.$f->max;
                }
                break;
            case 'textarea':
                $r[] = 'string';
                if ($f->max) {
                    $r[] = 'max:'.$f->max;
                }
                break;
            case 'number':
                $r[] = 'numeric';
                if ($f->minValue !== null) {
                    $r[] = 'min:'.$f->minValue;
                }
                if ($f->maxValue !== null) {
                    $r[] = 'max:'.$f->maxValue;
                }
                break;
            case 'select':
                if ($f->get('multiple')) {
                    $r[] = 'array';
                } else {
                    $r[] = Rule::in(array_map('strval', array_keys($f->optionList())));
                }
                break;
            case 'permissions':
                $r[] = 'array';
                break;
            case 'toggle':
                $r = ['boolean'];
                break;
            case 'date':
            case 'datetime':
                $r[] = 'date';
                break;
            case 'rich':
                $r[] = 'string';
                break;
            case 'images':
                $r[] = 'array';
                break;
            case 'image':
            case 'video':
            case 'file':
                $r[] = 'string';
                $r[] = self::pathRule();
                break;
            case 'color':
                $r[] = 'string';
                $r[] = 'max:20';
                break;
            case 'repeater':
                $r = ['array'];
                if ($f->get('minItems')) {
                    $r[] = 'min:'.$f->get('minItems');
                    array_unshift($r, 'required');
                } else {
                    array_unshift($r, 'nullable');
                }
                break;
            case 'builder':
                $r = ['nullable', 'array'];
                if ($limit = self::blockLimitRule($f)) {
                    $r[] = $limit;
                }
                break;
        }

        if ($f->alphaDash) {
            $r[] = 'alpha_dash';
        }
        if ($f->unique) {
            $r[] = Rule::unique($model->getTable(), $f->name)->ignore($record?->getKey());
        }
        array_push($r, ...$f->rules);

        return $r;
    }

    /**
     * Block::maxItems() on the server. The form greys a block out in its "Add section" menu once the limit is reached;
     * this is the same limit for a hand-made request.
     */
    private static function blockLimitRule(Field $builder): ?\Closure
    {
        $limits = [];
        foreach ($builder->get('blocks', []) as $block) {
            if ($block->max !== null) {
                $limits[$block->type] = $block;
            }
        }
        if (! $limits) {
            return null;
        }

        return function (string $attribute, mixed $value, \Closure $fail) use ($limits): void {
            $count = array_count_values(array_map(fn ($item) => is_array($item) ? (string) ($item['type'] ?? '') : '', (array) $value));
            foreach ($limits as $type => $block) {
                if (($count[$type] ?? 0) > $block->max) {
                    $fail($block->max === 1
                        ? __('admin.block_once', ['label' => $block->label])
                        : __('admin.block_max', ['label' => $block->label, 'max' => $block->max]));
                }
            }
        };
    }

    /** A stored file path must stay inside the public disk. */
    private static function pathRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && (str_contains($value, '..') || str_starts_with($value, '/') || str_contains($value, "\0"))) {
                $fail('The file path is not valid.');
            }
        };
    }

    // ---- saving -------------------------------------------------------------------------------------------------

    /** Put dehydrated values on a record. A dotted name (data.header_title) changes one key inside a JSON column and leaves the rest. */
    public static function fill(Model $record, array $data): void
    {
        foreach ($data as $name => $value) {
            if (! str_contains($name, '.')) {
                $record->setAttribute($name, $value);

                continue;
            }
            $top = Str::before($name, '.');
            $json = $record->getAttribute($top);
            $json = is_array($json) ? $json : [];
            Arr::set($json, Str::after($name, '.'), $value);
            $record->setAttribute($top, $json);
        }
    }
}
