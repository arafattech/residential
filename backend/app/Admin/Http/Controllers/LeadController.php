<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Form\Field;
use App\Admin\Form\Schema;
use App\Admin\Registry;
use App\Admin\Resources\LeadResource;
use App\Admin\Support\Toast;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadTask;
use App\Support\Crm;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What the lead screens do beyond the standard list/form/delete of ResourceController: the CSV export, the two bulk
 * actions, "Convert to customer" and the timeline / follow-up task panels under the edit form.
 * Who may see which lead is decided once, by LeadResource::query(); an agent asking for another agent's lead gets a 404.
 */
class LeadController extends Controller
{
    private const CSV_HEADINGS = ['ID', 'Received', 'Type', 'Status', 'Name', 'Phone', 'Email', 'Project', 'Assigned to', 'Source', 'Budget', 'Land address', 'Land size', 'Message'];

    public function __construct(private Registry $registry) {}

    private function resource(Request $request): LeadResource
    {
        /** @var LeadResource $resource */
        $resource = $this->registry->get('leads');
        abort_unless($resource->canAccess($request->user()), 403);

        return $resource;
    }

    private function lead(LeadResource $resource, Request $request, mixed $id): Lead
    {
        $lead = $resource->query()->findOrFail($id);
        abort_unless($resource->canEdit($request->user(), $lead), 403);

        return $lead;
    }

    // ---- list: CSV and bulk actions -----------------------------------------------------------------------------

    /** CSV of whatever the list currently shows (search and filters applied), oldest lead first. */
    public function export(Request $request): StreamedResponse
    {
        $resource = $this->resource($request);
        abort_unless(Crm::seesAll($request->user()), 403);

        $query = $resource->indexQuery($request, unordered: true)->orderBy((new Lead)->getQualifiedKeyName());
        $name = 'leads-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8
            fputcsv($out, self::CSV_HEADINGS, ',', '"', '\\');
            $query->chunk(500, function ($leads) use ($out) {
                foreach ($leads as $l) {
                    fputcsv($out, array_map(fn ($v) => self::safe($v), [
                        $l->id, $l->created_at?->format('Y-m-d H:i'), Crm::TYPES[$l->type] ?? $l->type, Crm::STATUSES[$l->status] ?? $l->status,
                        $l->name, $l->phone, $l->email, $l->project?->name, $l->assignee?->name, $l->source, $l->budget, $l->land_address, $l->land_size, $l->message,
                    ]), ',', '"', '\\');
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops a cell such as "=cmd()" from running as a formula when the CSV is opened in Excel. */
    private static function safe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }

    public function bulkAssign(Request $request): RedirectResponse
    {
        $resource = $this->resource($request);
        abort_unless(Crm::seesAll($request->user()), 403);

        $data = $request->validate(['assigned_to' => ['required', Rule::in(array_map('strval', array_keys(Crm::agents())))]]);
        $leads = $this->selected($resource, $request);
        if ($leads === null) {
            return $this->backToList($resource);
        }

        foreach ($leads as $lead) {
            $lead->update(['assigned_to' => $data['assigned_to']]);
        }
        Toast::success($leads->count().' leads assigned');

        return $this->backToList($resource);
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $resource = $this->resource($request);

        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Crm::STATUSES))]]);
        $leads = $this->selected($resource, $request);
        if ($leads === null) {
            return $this->backToList($resource);
        }

        foreach ($leads as $lead) {
            $lead->update(['status' => $data['status']]);
        }
        Toast::success($leads->count().' leads updated');

        return $this->backToList($resource);
    }

    /** The ticked leads this person may see, or null (with a notice) when nothing was ticked. */
    private function selected(LeadResource $resource, Request $request): ?Collection
    {
        $ids = array_values(array_filter((array) $request->input('ids', []), fn ($id) => $id !== '' && $id !== null));
        if (! $ids) {
            Toast::warning(__('admin.nothing_selected'));

            return null;
        }

        return $resource->query()->whereKey($ids)->get();
    }

    /** Back to the list the person came from (same search, filters and page). */
    private function backToList(LeadResource $resource): RedirectResponse
    {
        return back(fallback: $resource->url('index'));
    }

    // ---- edit page: convert --------------------------------------------------------------------------------------

    /** Creates a customer from the lead and marks the lead as Won. */
    public function convert(Request $request, string $record): RedirectResponse
    {
        $resource = $this->resource($request);
        $lead = $this->lead($resource, $request, $record);

        if ($lead->customer) {
            Toast::warning('This lead is already a customer.');

            return redirect($resource->url('edit', $lead));
        }

        $by = $request->user()->id;
        DB::transaction(function () use ($lead, $by) {
            Customer::create([
                'lead_id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
                'project_id' => $lead->project_id, 'converted_by' => $by,
            ]);
            $lead->update(['status' => 'won']);
            $lead->activities()->create(['user_id' => $by, 'type' => 'note', 'body' => 'Converted to customer']);
        });
        Toast::success('Customer created');

        return redirect($resource->url('edit', $lead));
    }

    // ---- edit page: timeline ------------------------------------------------------------------------------------

    public function storeActivity(Request $request, string $record): RedirectResponse
    {
        $resource = $this->resource($request);
        $lead = $this->lead($resource, $request, $record);
        $back = $resource->url('edit', $lead).'#timeline';

        $data = $this->panelInput($request, 'activity', $resource->activityFields(), new LeadActivity, $back);
        $lead->activities()->create(['user_id' => $request->user()->id, 'type' => $data['type'], 'body' => $data['body']]);
        Toast::created('timeline entry');

        return redirect($back);
    }

    // ---- edit page: follow-up tasks -----------------------------------------------------------------------------

    public function storeTask(Request $request, string $record): RedirectResponse
    {
        $resource = $this->resource($request);
        $lead = $this->lead($resource, $request, $record);
        $back = $resource->url('edit', $lead).'#tasks';

        $data = $this->panelInput($request, 'task', $resource->taskFields(), new LeadTask, $back);
        // the follow-up belongs to whoever owns the lead (or to the person adding it when nobody does)
        $lead->tasks()->create([
            'user_id' => $lead->assigned_to ?: $request->user()->id, 'title' => $data['title'], 'due_at' => Carbon::parse($data['due_at']),
        ]);
        Toast::created('task');

        return redirect($back);
    }

    public function doneTask(Request $request, string $record, string $task): RedirectResponse
    {
        $resource = $this->resource($request);
        $lead = $this->lead($resource, $request, $record);
        $row = $lead->tasks()->findOrFail($task);

        if (! $row->done_at) {
            $row->update(['done_at' => now()]);
            $lead->activities()->create(['user_id' => $request->user()->id, 'type' => 'note', 'body' => 'Task done: '.$row->title]);
            Toast::success('Task marked as done');
        }

        return redirect($resource->url('edit', $lead).'#tasks');
    }

    public function destroyTask(Request $request, string $record, string $task): RedirectResponse
    {
        $resource = $this->resource($request);
        $lead = $this->lead($resource, $request, $record);

        $lead->tasks()->findOrFail($task)->delete();
        Toast::deleted('task');

        return redirect($resource->url('edit', $lead).'#tasks');
    }

    // ---- shared by the two panels -------------------------------------------------------------------------------

    /**
     * Checks and reads one panel form with the same Schema code as every other form. On errors the person is sent back
     * to the panel with the messages; what they typed is kept under its own session key, because the edit page fills
     * the lead form from old() and would otherwise show it empty.
     *
     * @param  list<Field>  $fields
     * @return array<string, mixed>
     */
    private function panelInput(Request $request, string $key, array $fields, Model $model, string $back): array
    {
        $input = (array) $request->input($key, []);

        [$rules, $names] = Schema::rules($fields, $input, $model, null, 'create', $key);
        $validator = Validator::make($request->all(), $rules, [], $names);
        if ($validator->fails()) {
            throw new HttpResponseException(redirect($back)->withErrors($validator)->with(LeadResource::PANEL_INPUT, [$key => $input]));
        }

        return Schema::dehydrate($fields, $input, null, 'create');
    }
}
