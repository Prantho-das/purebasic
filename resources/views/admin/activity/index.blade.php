@extends('layouts.admin')
{{-- Activity log (read-only): sign-ins, every data-changing admin request, and detailed before/after changes. --}}
@php
    $AP = \App\Support\ActivityPresenter::class;
    $filtered = $f['user'] !== '' || $f['q'] !== '' || $f['type'] !== '' || $f['id'] !== '' || $f['from'] || $f['to'];
    $tabUrl = function ($t) use ($f) {
        $q = array_filter(array_merge($f, ['tab' => $t === 'all' ? '' : $t]), 'strlen');
        return url('/admin/activity') . ($q ? '?' . http_build_query($q) : '');
    };
    $adminName = [];
    foreach ($admins as $a) { $adminName[$a->id] = $a->name; }
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Activity log',
        'sub' => $ready ? number_format($entries->total()) . ' ' . str_plural('entry', $entries->total()) . ($filtered || $f['tab'] !== 'all' ? ' (filtered)' : '') : 'Not started yet',
    ])
    @endcomponent

    @if(!$ready)
        <div class="ad-card">
            @include('admin.components.empty-state', ['icon' => 'fa-stream', 'title' => 'The log table isn’t there yet',
                'text' => 'Run the migrations on the server (2026_12_10_000002). Until then entries go to the Laravel log file.'])
        </div>
    @else
        <nav class="ad-tabs" aria-label="Kind of entry">
            @foreach($tabs as $key => $label)
                <a href="{{ $tabUrl($key) }}" @if($f['tab'] === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ad-card">
            <form class="ad-filters" method="get" action="{{ url('/admin/activity') }}">
                @if($f['tab'] !== 'all')<input type="hidden" name="tab" value="{{ $f['tab'] }}">@endif
                <div class="ad-filters__field">
                    <label for="f-user">Who</label>
                    <select id="f-user" name="user" class="form-control">
                        <option value="">Anyone</option>
                        @foreach($admins as $a)
                            <option value="{{ $a->id }}" @if($f['user'] === (string) $a->id) selected @endif>{{ $a->name }}</option>
                        @endforeach
                        <option value="none" @if($f['user'] === 'none') selected @endif>Not signed in</option>
                    </select>
                </div>
                <div class="ad-filters__field ad-filters__field--grow">
                    <label for="f-q">Search</label>
                    <input id="f-q" class="form-control" type="search" name="q" value="{{ $f['q'] }}" placeholder="Action, URL, value or IP">
                </div>
                <div class="ad-filters__field">
                    <label for="f-type">About</label>
                    <select id="f-type" name="type" class="form-control">
                        <option value="">Anything</option>
                        @foreach($types as $t)
                            <option value="{{ $t }}" @if($f['type'] === $t) selected @endif>{{ str_replace('_', ' ', $t) }}</option>
                        @endforeach
                    </select>
                </div>
                @if($f['id'] !== '')<input type="hidden" name="id" value="{{ $f['id'] }}">@endif
                <div class="ad-filters__field">
                    <label for="f-from">From</label>
                    <input id="f-from" class="form-control" type="date" name="from" value="{{ $f['from'] }}">
                </div>
                <div class="ad-filters__field">
                    <label for="f-to">To</label>
                    <input id="f-to" class="form-control" type="date" name="to" value="{{ $f['to'] }}">
                </div>
                <div class="ad-filters__actions">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    @if($f['id'] !== '')
                        <a href="{{ url('/admin/activity') . '?' . http_build_query(array_filter(array_merge($f, ['id' => '']), 'strlen')) }}" class="btn btn-secondary" title="Show every ID">#{{ $f['id'] }} <i class="fas fa-times" aria-hidden="true"></i><span class="sr-only">remove ID filter</span></a>
                    @endif
                    @if($filtered)<a href="{{ url('/admin/activity') . ($f['tab'] !== 'all' ? '?tab=' . $f['tab'] : '') }}" class="btn btn-secondary">Clear</a>@endif
                </div>
            </form>

            @if($entries->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-stream', 'title' => ($filtered || $f['tab'] !== 'all') ? 'Nothing matches' : 'Nothing logged yet'])
            @else
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead>
                        <tr>
                            <th>When</th>
                            <th>Who</th>
                            <th>What</th>
                            <th>Details</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($entries as $e)
                            @php
                                list($label, $tone) = $AP::label($e);
                                list($subject, $subjectUrl) = $AP::subject($e);
                                $rows = $AP::details($e);
                                $isChange = $e->action !== 'request' && strpos($e->action, 'auth.') !== 0;
                                $after = $e->action === 'request' ? $AP::decode($e->after) : null;
                            @endphp
                            <tr>
                                <td class="ad-nowrap tabular" title="{{ $e->created_at }}">
                                    {{ \Carbon\Carbon::parse($e->created_at)->format('j M Y') }}
                                    <div class="ad-cell-sub">{{ \Carbon\Carbon::parse($e->created_at)->format('g:i:s a') }}</div>
                                </td>
                                <td>
                                    @if($e->user_id)
                                        <a href="{{ url('/admin/activity?user=' . $e->user_id) }}" class="ad-cell-main">{{ $e->user_name ?: 'Admin #' . $e->user_id }}</a>
                                    @else
                                        <span class="text-muted">Not signed in</span>
                                    @endif
                                    @if($e->ip)<div class="ad-cell-sub tabular">{{ $e->ip }}</div>@endif
                                </td>
                                <td style="max-width:420px">
                                    @include('admin.components.chip', ['tone' => $tone, 'label' => $label])
                                    @if($subject !== '')
                                        @if($e->action === 'request')
                                            <div class="ad-log-path mt-1">{{ $subject }}</div>
                                            @if(!empty($after['result']))<div class="ad-cell-sub">{{ \Illuminate\Support\Str::limit($after['result'], 120) }}</div>@endif
                                        @elseif($subjectUrl)
                                            <a href="{{ $subjectUrl }}" class="ad-cell-sub d-inline-block ml-1">{{ $subject }}</a>
                                        @else
                                            <span class="ad-cell-sub d-inline-block ml-1">{{ $subject }}</span>
                                        @endif
                                    @endif
                                    @if(strpos($e->action, 'auth.') === 0)
                                        @php($auth = $AP::decode($e->after))
                                        @if(!empty($auth['email']))<div class="ad-cell-sub">{{ $auth['email'] }}</div>@endif
                                    @endif
                                </td>
                                <td>
                                    @if($rows)
                                        <details class="ad-log-detail">
                                            <summary>{{ $isChange ? count($rows) . ' ' . str_plural('field', count($rows)) : 'Show' }}</summary>
                                            <table class="ad-log-kv">
                                                @foreach($rows as $r)
                                                    <tr>
                                                        <th scope="row">{{ $r[0] }}</th>
                                                        <td>
                                                            @if($r[1] !== null && $r[2] !== null)
                                                                <span class="ad-log-old">{{ \Illuminate\Support\Str::limit($r[1], 400) }}</span> → <span class="ad-log-new">{{ \Illuminate\Support\Str::limit($r[2], 400) }}</span>
                                                            @elseif($r[1] !== null)
                                                                <span class="ad-log-old">{{ \Illuminate\Support\Str::limit($r[1], 600) }}</span>
                                                            @else
                                                                {{ \Illuminate\Support\Str::limit($r[2], 600) }}
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </table>
                                        </details>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($entries->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($entries->firstItem()) }}–{{ number_format($entries->lastItem()) }} of {{ number_format($entries->total()) }}</span>
                    {{ $entries->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
