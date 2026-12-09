{{--
    Under the lead form: the timeline and the follow-up tasks. Plain HTML forms that post to LeadController and come
    back to this page. The fields are drawn by the same form partial as every other form; the toasts and the delete
    question are the shared ones.
    Needs: $resource, $record, $activities, $tasks, $activityFields, $activityValues, $taskFields, $taskValues.
--}}
@push('head')
    <link rel="stylesheet" href="{{ asset('admin-ui/leads.css') }}?v={{ filemtime(public_path('admin-ui/leads.css')) }}">
@endpush

<div class="lead-panels">
    @include('admin.leads.timeline')
    @include('admin.leads.tasks')
</div>
