{{--
    The grid of the Roles page: one row per area (Leads, Pages, Site settings ...), one box per thing a role may do
    there. Built from Access::areas(), so a new resource appears by itself. Every box is name="permissions[]" with the
    permission as its value, so the form sends the ticked ones as a list (the same as a multiple select).
    forms.js (data-perms) does the "All" buttons and keeps View ticked wherever something else is.
--}}
@php
    use App\Admin\Access;

    $ticked = array_flip(array_map('strval', (array) $value));
    $groups = [];
    foreach (Access::areas() as $key => $area) {
        $groups[$area['group']][$key] = $area;
    }
@endphp
<div class="perms" id="{{ $id }}" data-perms>
    <div class="perms-bar">
        <button type="button" class="btn btn-sm" data-perms-all="1">Tick everything</button>
        <button type="button" class="btn btn-sm" data-perms-all="0">Clear everything</button>
    </div>

    @foreach ($groups as $group => $areas)
        <section class="perm-group">
            <h4 class="perm-group-title">{{ $group }}</h4>
            <div class="perm-head">
                <span>Area</span>
                @foreach (Access::ACTIONS as $action => $text)
                    <span><button type="button" class="link-btn" data-perm-col="{{ $action }}" title="Tick or clear {{ $text }} for every area in {{ $group }}">{{ $text }}</button></span>
                @endforeach
                <span></span>
            </div>

            @foreach ($areas as $key => $area)
                <div class="perm-row">
                    <div class="perm-name">{{ $area['label'] }}</div>
                    @foreach (Access::ACTIONS as $action => $text)
                        @if (in_array($action, $area['actions'], true))
                            <label class="perm-box">
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $key }}.{{ $action }}" data-perm="{{ $action }}" @checked(isset($ticked[$key.'.'.$action]))>
                                <span>{{ $text }}</span>
                            </label>
                        @else
                            <span class="perm-box perm-none" aria-hidden="true"></span>
                        @endif
                    @endforeach
                    <span class="perm-all"><button type="button" class="link-btn" data-perm-row title="Tick or clear everything for {{ $area['label'] }}">All</button></span>

                    @foreach ($area['extras'] as $ability => $text)
                        {{-- a flag says what a person is (gets leads) and gives no power: "All" and "Tick everything" leave it alone --}}
                        @php $flag = in_array($ability, $area['flags'], true); @endphp
                        <label class="perm-extra">
                            <input type="checkbox" name="{{ $name }}[]" value="{{ $key }}.{{ $ability }}" data-perm="{{ $ability }}"{{ $flag ? ' data-perm-flag' : '' }} @checked(isset($ticked[$key.'.'.$ability]))>
                            <span>{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
            @endforeach
        </section>
    @endforeach
</div>
