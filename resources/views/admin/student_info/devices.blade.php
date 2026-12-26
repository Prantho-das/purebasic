@extends('layouts.admin')
{{-- Device limit per student: the switch and limit, devices refused in the last 30 days, and blocked devices. --}}
@php
    $when = function ($t) { return $t ? \Carbon\Carbon::parse($t) : null; };
@endphp

@section('content')
    @component('admin.components.page-header', [
        'title' => 'Student devices',
        'sub' => 'Up to ' . \App\Support\StudentDevice::limitText($limit) . ' per student · ' . number_format($counts['students']) . ' allowed ' . str_plural('device', $counts['students']) . ' on record.',
    ])
        <a href="{{ url('/admin/student_info') }}" class="btn btn-secondary btn-sm">Students</a>
    @endcomponent

    @include('admin.inc.flash')

    <section class="ad-card" aria-labelledby="dv-rule">
        <div class="ad-card__body ad-switch-row">
            <div>
                <h2 class="ad-card__title mb-1" id="dv-rule">Device limit: {{ \App\Support\StudentDevice::limitText($limit) }}
                    @include('admin.components.chip', $enabled ? ['tone' => 'success', 'label' => 'On'] : ['tone' => 'neutral', 'label' => 'Off'])</h2>
                <p class="ad-cell-sub mb-0">
                    @if($enabled)
                        A student can use the first {{ \App\Support\StudentDevice::limitText($limit) }} they sign in from. Other devices are refused and listed below, so you can allow or block them.
                    @else
                        Students can sign in on any device. Devices are still recorded.
                    @endif
                </p>
            </div>
            @if($canManage)
                <div class="d-flex align-items-center flex-wrap" style="gap:8px">
                <form method="post" action="{{ route('admin.devices.setting') }}" class="d-flex align-items-center" style="gap:6px">
                    @csrf
                    <label for="dv-limit" class="mb-0 ad-cell-sub">Devices per student</label>
                    <select id="dv-limit" name="limit" class="form-control form-control-sm" style="width:auto">
                        @for($i = 1; $i <= \App\Support\StudentDevice::MAX_LIMIT; $i++)
                            <option value="{{ $i }}" @if($i === $limit) selected @endif>{{ $i }}</option>
                        @endfor
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                </form>
                <form method="post" action="{{ route('admin.devices.setting') }}"
                      data-confirm="{{ $enabled ? 'Turn off the device limit? Students can then sign in on any device.' : 'Turn on the device limit? Each student can then sign in on up to ' . \App\Support\StudentDevice::limitText($limit) . '.' }}"
                      data-confirm-label="{{ $enabled ? 'Turn off' : 'Turn on' }}">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $enabled ? '0' : '1' }}">
                    <button type="submit" class="btn {{ $enabled ? 'btn-secondary' : 'btn-primary' }} btn-sm">{{ $enabled ? 'Turn off' : 'Turn on' }}</button>
                </form>
                </div>
            @endif
        </div>
    </section>

    <nav class="ad-tabs" aria-label="Devices">
        <a href="{{ route('admin.devices', ['tab' => 'refused']) }}" @if($tab === 'refused') aria-current="page" @endif>Refused, last 30 days <span class="ad-tabs__n">{{ number_format($counts['refused']) }}</span></a>
        <a href="{{ route('admin.devices', ['tab' => 'blocked']) }}" @if($tab === 'blocked') aria-current="page" @endif>Blocked <span class="ad-tabs__n">{{ number_format($counts['blocked']) }}</span></a>
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ route('admin.devices') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="dv-q">Student</label>
                <input id="dv-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="ID, name or mobile">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Find</button>
                @if($q !== '')<a class="btn btn-secondary" href="{{ route('admin.devices', ['tab' => $tab]) }}">Clear</a>@endif
            </div>
        </form>

        @if($rows->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-mobile-alt',
                'title' => $tab === 'blocked' ? 'No blocked devices' : 'No device was refused in the last 30 days'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>{{ $tab === 'blocked' ? 'Blocked device' : 'Device that was refused' }}</th>
                        <th>{{ $tab === 'blocked' ? 'Last tried' : 'Tried' }}</th>
                        <th>Devices in use</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $d)
                        @php($now = $allowed->get($d->student_id))
                        <tr>
                            <td>
                                <a class="ad-cell-main" href="{{ route('admin.student', $d->student_id) }}">{{ $d->student_name ?: 'No name' }}</a>
                                <div class="ad-cell-sub tabular">#{{ $d->student_id }}@if($d->student_mobile) · {{ $d->student_mobile }}@endif</div>
                            </td>
                            <td>{{ $d->label ?: 'Unknown device' }}<div class="ad-cell-sub" title="{{ $d->user_agent }}">@if($d->ip)IP {{ $d->ip }}@endif</div></td>
                            <td class="tabular ad-nowrap">
                                @if($t = $when($d->last_refused_at))
                                    {{ $t->format('j M Y, g:i A') }}<div class="ad-cell-sub">{{ $t->diffForHumans() }}</div>
                                @else
                                    <span class="ad-cell-sub">Not since it was blocked</span>
                                @endif
                            </td>
                            <td>
                                @if($now)
                                    @foreach($now as $a)
                                        <div>{{ $a->label }} <span class="ad-cell-sub">· used {{ $a->last_seen_at ? \Carbon\Carbon::parse($a->last_seen_at)->diffForHumans() : '—' }}</span></div>
                                    @endforeach
                                @else
                                    <span class="ad-cell-sub">None</span>
                                @endif
                            </td>
                            <td class="ad-col-actions">
                                @if($canManage)
                                    @if($tab === 'blocked')
                                        <a data-post href="{{ route('admin.devices.action', [$d->student_id, $d->id, 'unblock']) }}" class="btn btn-secondary btn-sm"
                                           data-confirm="Unblock {{ $d->label }} for {{ $d->student_name ?: 'this student' }}?" data-confirm-label="Unblock">Unblock</a>
                                    @else
                                        <a data-post href="{{ route('admin.devices.action', [$d->student_id, $d->id, 'allow']) }}" class="btn btn-primary btn-sm"
                                           data-confirm="Allow {{ $d->label }} for {{ $d->student_name ?: 'this student' }}?{{ $now && $now->count() >= $limit ? ' All ' . $limit . ' slots are taken, so ' . $now->sortBy('last_seen_at')->first()->label . ' (used least recently) is signed out.' : '' }}" data-confirm-label="Allow">Allow this device</a>
                                        <a data-post href="{{ route('admin.devices.action', [$d->student_id, $d->id, 'block']) }}" class="btn btn-secondary btn-sm"
                                           data-confirm="Block {{ $d->label }} for {{ $d->student_name ?: 'this student' }}? It can no longer sign in to this account." data-confirm-label="Block">Block</a>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($rows->firstItem()) }}–{{ number_format($rows->lastItem()) }} of {{ number_format($rows->total()) }}</span>
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
