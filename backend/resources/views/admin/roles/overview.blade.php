{{--
    Under the list of roles: who can do what, area by area (shown by RoleResource::indexFooterView). A filled letter is
    allowed: V View, C Create, E Edit, D Delete. Extra abilities (all leads, upload ...) follow as small tags. Super Admin is
    left out, it may do everything. Needs: $roles (without Super Admin, with their permissions), $granted (role id =>
    permission name => position), $areas (Access::areas()).
--}}
@php
    use App\Admin\Access;
    use Illuminate\Support\Str;

    $groups = [];
    foreach ($areas as $key => $area) {
        $groups[$area['group']][$key] = $area;
    }
@endphp
<section class="card panel overview page-section">
    <h2 class="panel-title">Who can do what</h2>
    <p class="muted overview-help">
        <span class="pm on" aria-hidden="true">V</span> View
        <span class="pm on" aria-hidden="true">C</span> Create
        <span class="pm on" aria-hidden="true">E</span> Edit
        <span class="pm on" aria-hidden="true">D</span> Delete.
        A grey letter is not allowed, a dash means nothing in that area. Super Admin can do everything.
    </p>
    <div class="table-wrap">
        <table class="table overview-table">
            <thead>
                <tr>
                    <th>Area</th>
                    @foreach ($roles as $role)
                        <th>{{ $role->name }}</th>
                    @endforeach
                </tr>
            </thead>
            @foreach ($groups as $group => $rows)
                <tbody>
                    <tr class="overview-group"><th colspan="{{ $roles->count() + 1 }}">{{ $group }}</th></tr>
                    @foreach ($rows as $key => $area)
                        <tr>
                            <th scope="row">{{ $area['label'] }}</th>
                            @foreach ($roles as $role)
                                @php
                                    $has = $granted[$role->id] ?? [];
                                    $given = fn (string $ability) => isset($has[$key.'.'.$ability]);
                                    $allowed = collect(Access::ACTIONS)->filter(fn ($text, $action) => in_array($action, $area['actions'], true) && $given($action))->values()
                                        ->merge(collect($area['extras'])->filter(fn ($text, $ability) => $given($ability))->keys()->map(fn ($ability) => $area['labels'][$ability] ?? Str::headline($ability)));
                                @endphp
                                <td>
                                    @if ($allowed->isEmpty())
                                        <span class="muted" aria-hidden="true">–</span><span class="visually-hidden">Nothing</span>
                                    @else
                                        <span class="visually-hidden">{{ $allowed->implode(', ') }}</span>
                                        <span class="pm-cell" aria-hidden="true">
                                            @if ($area['actions'])
                                                <span class="pm-strip">
                                                    @foreach (Access::ACTIONS as $action => $text)
                                                        @if (in_array($action, $area['actions'], true))
                                                            <span class="pm {{ $given($action) ? 'on' : 'off' }}" title="{{ $text }}">{{ Str::substr($text, 0, 1) }}</span>
                                                        @else
                                                            <span class="pm none"></span>
                                                        @endif
                                                    @endforeach
                                                </span>
                                            @endif
                                            @php $tags = collect($area['extras'])->filter(fn ($description, $ability) => $given($ability)); @endphp
                                            @if ($tags->isNotEmpty())
                                                <span class="pm-extras">
                                                    @foreach ($tags as $ability => $description)
                                                        <span class="pm-extra" title="{{ $description }}">{{ $area['labels'][$ability] ?? Str::headline($ability) }}</span>
                                                    @endforeach
                                                </span>
                                            @endif
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </div>
</section>
