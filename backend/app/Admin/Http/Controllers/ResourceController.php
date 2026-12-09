<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Form\Schema;
use App\Admin\Registry;
use App\Admin\Resource;
use App\Admin\Support\Toast;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * The one controller behind every resource: list, create, edit, save, delete, bulk delete, switches, drag order.
 * The resource class says WHAT (columns, fields, who may); this class does it, and every message comes from Toast.
 */
class ResourceController extends Controller
{
    public function __construct(private Registry $registry) {}

    private function resource(Request $request): Resource
    {
        $resource = $this->registry->current($request);
        abort_unless($resource->canAccess($request->user()), 403);

        return $resource;
    }

    private function record(Resource $resource, mixed $id): Model
    {
        return $resource->query()->findOrFail($id);
    }

    public function index(Request $request): View
    {
        $resource = $this->resource($request);
        $user = $request->user();
        $reordering = $resource->reorderColumn() && $request->boolean('reorder') && $resource->canEdit($user);
        $query = $resource->indexQuery($request);
        $sizes = $resource->perPage();

        if ($reordering || $sizes === false) {
            $records = $query->get();
            $perPage = null;
        } else {
            $perPage = in_array((int) $request->query('per_page'), $sizes, true) ? (int) $request->query('per_page') : $sizes[0];
            $records = $query->paginate($perPage)->withQueryString();
        }

        return view('admin.resource.index', [
            'resource' => $resource, 'records' => $records, 'reordering' => $reordering, 'perPage' => $perPage, 'sizes' => $sizes,
        ]);
    }

    public function create(Request $request): View
    {
        $resource = $this->resource($request);
        abort_unless($resource->canCreate($request->user()), 403);
        $fields = $resource->fields();

        return view('admin.resource.form', [
            'resource' => $resource, 'record' => null, 'operation' => 'create', 'fields' => $fields,
            'values' => array_replace(Schema::defaults($fields, 'create'), old()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $resource = $this->resource($request);
        abort_unless($resource->canCreate($request->user()), 403);

        $record = new ($resource->model());
        $this->persist($resource, $record, $request, 'create');
        Toast::created($resource->label());

        return redirect($resource->redirectAfterSave($record, 'create'));
    }

    public function edit(Request $request, string $record): View
    {
        $resource = $this->resource($request);
        $model = $this->record($resource, $record);
        abort_unless($resource->canEdit($request->user(), $model), 403);
        $fields = $resource->fields();

        return view('admin.resource.form', [
            'resource' => $resource, 'record' => $model, 'operation' => 'edit', 'fields' => $fields,
            'values' => array_replace(Schema::hydrate($fields, $model, 'edit'), old()),
        ]);
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $resource = $this->resource($request);
        $model = $this->record($resource, $record);
        abort_unless($resource->canEdit($request->user(), $model), 403);

        $this->persist($resource, $model, $request, 'edit');
        Toast::saved($resource->label());

        return redirect($resource->redirectAfterSave($model, 'edit'));
    }

    public function destroy(Request $request, string $record): RedirectResponse
    {
        $resource = $this->resource($request);
        $model = $this->record($resource, $record);
        abort_unless($resource->canDelete($request->user(), $model), 403);

        $model->delete();
        Toast::deleted($resource->label());

        return redirect($resource->url('index'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $resource = $this->resource($request);
        abort_unless($resource->canBulkDelete($request->user()), 403);
        $ids = array_values(array_filter((array) $request->input('ids', []), fn ($id) => $id !== '' && $id !== null));
        if (! $ids) {
            Toast::warning(__('admin.nothing_selected'));

            return back();
        }

        // check everything first, so a refusal never leaves a half done delete behind
        $models = $resource->query()->whereKey($ids)->get();
        foreach ($models as $model) {
            abort_unless($resource->canDelete($request->user(), $model), 403);
        }
        DB::transaction(fn () => $models->each->delete());
        Toast::bulkDeleted($models->count(), $resource->plural());

        return redirect($resource->url('index'));
    }

    /** A switch in a list was flipped. */
    public function toggle(Request $request, string $record): JsonResponse
    {
        $resource = $this->resource($request);
        $model = $this->record($resource, $record);
        $field = (string) $request->input('field');
        abort_unless(in_array($field, $resource->toggleFields(), true) && $resource->canEdit($request->user(), $model), 403);

        $state = $request->boolean('value');
        $model->setAttribute($field, $state);
        $model->save();

        $result = $resource->toggled($model, $field, $state) ?? [];
        $toast = $result['toast'] ?? Toast::make('success', __('admin.saved', ['label' => ucfirst($resource->label())]));
        if (! empty($result['reload'])) {
            session()->push(Toast::SESSION_KEY, $toast); // shown after the page reloads
            $toast = null;
        }

        return response()->json(['ok' => true, 'state' => $state, 'toast' => $toast, 'reload' => ! empty($result['reload'])]);
    }

    /** Rows were dragged into a new order: save it as 1, 2, 3 ... */
    public function reorder(Request $request): JsonResponse
    {
        $resource = $this->resource($request);
        $column = $resource->reorderColumn();
        abort_unless($column && $resource->canEdit($request->user()), 403);

        $order = array_values(array_filter((array) $request->input('order', [])));
        DB::transaction(function () use ($resource, $column, $order) {
            foreach ($order as $i => $id) {
                if ($model = $resource->query()->find($id)) {
                    $model->setAttribute($column, $i + 1);
                    $model->save();
                }
            }
        });

        return Toast::json('success', __('admin.reordered'), extra: ['ok' => true]);
    }

    /** A text in a form that follows other fields while the person types (see Field::placeholder). */
    public function live(Request $request, string $name): JsonResponse
    {
        $resource = $this->resource($request);
        $record = $request->filled('_record') ? $resource->query()->find($request->input('_record')) : null;
        $field = collect(Schema::dataFields($resource->fields(), $record, $record ? 'edit' : 'create'))->first(fn ($f) => $f->name === $name && in_array($f->type, ['placeholder', 'preview'], true));
        abort_unless($field, 404);

        $state = (array) $request->input('state', []);
        $out = $field->type === 'preview' ? ($field->get('html'))($state) : ($field->get('content'))($record, $state);

        return response()->json(['html' => e($out)]);
    }

    // ---- saving, shared by create and update --------------------------------------------------------------------

    private function persist(Resource $resource, Model $record, Request $request, string $operation): void
    {
        $fields = $resource->fields();
        $input = $request->except(['_token', '_method']);
        $existing = $record->exists ? $record : null;

        [$rules, $names] = Schema::rules($fields, $input, $record, $existing, $operation);
        Validator::make($input, $rules, [], $names)->validate();

        $data = Schema::dehydrate($fields, $input, $existing, $operation);
        $data = $existing ? $resource->mutateBeforeSave($data, $record, $request) : $resource->mutateBeforeCreate($data, $request);

        Schema::fill($record, $data);
        DB::transaction(function () use ($record, $resource, $request, $operation) {
            $record->save();
            $resource->afterSave($record, $request, $operation);
        });
    }
}
