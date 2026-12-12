@extends('layouts.admin')
{{-- Phone lists: filter students, then copy or download their numbers. Read-only. --}}
@php
    $PL = \App\Http\Controllers\Admin\PhoneListController::class;
    $query = array_filter($f, 'strlen');
    $dl = function ($format) use ($query) { return url('/admin/mobile_info') . '?' . http_build_query($query + ['format' => $format]); };
    $filtered = $f['who'] !== 'all' || $f['batch'] !== '' || $f['from'] !== '' || $f['to'] !== '' || $f['q'] !== '' || $f['valid'];
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Phone lists',
        'sub' => number_format($stats['numbers']) . ' ' . str_plural('number', $stats['numbers']) . ' · ' . number_format($stats['students']) . ' ' . str_plural('student', $stats['students']),
    ])
        <a href="{{ $dl('csv') }}" class="btn btn-secondary" @if(!$stats['students']) aria-disabled="true" tabindex="-1" style="pointer-events:none;opacity:.5" @endif><i class="fas fa-file-csv" aria-hidden="true"></i> Download CSV</a>
        <a href="{{ $dl('txt') }}" class="btn btn-secondary" @if(!$stats['numbers']) aria-disabled="true" tabindex="-1" style="pointer-events:none;opacity:.5" @endif><i class="fas fa-file-alt" aria-hidden="true"></i> Numbers (.txt)</a>
    @endcomponent

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/mobile_info') }}">
            <div class="ad-filters__field">
                <label for="f-number">Number</label>
                <select id="f-number" name="number" class="form-control">
                    @foreach($numberTypes as $k => $label)<option value="{{ $k }}" @if($f['number'] === $k) selected @endif>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-who">Who</label>
                <select id="f-who" name="who" class="form-control">
                    @foreach($who as $k => $label)<option value="{{ $k }}" @if($f['who'] === $k) selected @endif>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field" style="min-width:220px">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">Any batch</option>
                    @foreach($batches as $b)<option value="{{ $b->id }}" @if($f['batch'] === (string) $b->id) selected @endif>{{ $b->plan }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-from">Joined from</label>
                <input id="f-from" class="form-control" type="date" name="from" value="{{ $f['from'] }}">
            </div>
            <div class="ad-filters__field">
                <label for="f-to">to</label>
                <input id="f-to" class="form-control" type="date" name="to" value="{{ $f['to'] }}">
            </div>
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Search</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $f['q'] }}" placeholder="Name, student ID, e-mail or number">
            </div>
            <div class="ad-filters__field">
                <label for="f-style">Write as</label>
                <select id="f-style" name="style" class="form-control">
                    <option value="local" @if($f['style'] === 'local') selected @endif>01712345678</option>
                    <option value="intl" @if($f['style'] === 'intl') selected @endif>+8801712345678</option>
                </select>
            </div>
            <div class="ad-filters__field" style="align-self:flex-end;padding-bottom:8px">
                <label class="mb-0" style="font-weight:500"><input type="checkbox" name="valid" value="1" @if($f['valid']) checked @endif> Bangladesh mobiles only</label>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($filtered || $f['number'] !== 'mobile' || $f['style'] !== 'local')<a href="{{ url('/admin/mobile_info') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($stats['numbers'])
            <div class="pl-copy">
                <div class="pl-copy__text">
                    <strong class="tabular">{{ number_format($stats['numbers']) }}</strong> {{ str_plural('number', $stats['numbers']) }}, each once
                    @if($stats['missing'])<span class="ad-cell-sub"> · {{ number_format($stats['missing']) }} {{ str_plural('student', $stats['missing']) }} without one</span>@endif
                    @if($stats['check'] && !$f['valid'])<span class="ad-cell-sub"> · {{ number_format($stats['check']) }} not a Bangladesh mobile (marked “Check”)</span>@endif
                </div>
                <div class="pl-copy__actions">
                    <button type="button" class="btn btn-primary btn-sm" data-copy="lines"><i class="fas fa-copy" aria-hidden="true"></i> Copy, one per line</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="comma">Copy, comma-separated</button>
                    <span class="pl-copy__done" role="status" aria-live="polite"></span>
                </div>
                <textarea id="pl-numbers" class="sr-only" tabindex="-1" aria-hidden="true" readonly>{{ implode("\n", $numbers) }}</textarea>
            </div>
        @endif

        @if($items->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-phone', 'title' => $filtered ? 'Nothing matches' : 'No students yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>Mobile</th>
                        <th>WhatsApp</th>
                        <th>Approved batches</th>
                        <th>Joined</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $r)
                        @php
                            $mobile = $PL::clean($r->mobile);
                            $wa = $PL::clean($r->whatsapp_number);
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.student', $r->id) }}" class="ad-cell-main">{{ $r->name ?: 'Student #' . $r->id }}</a>
                                <div class="ad-cell-sub tabular">{{ $r->student_id }}@if($r->email) · {{ $r->email }}@endif</div>
                            </td>
                            @foreach([[$mobile, 'tel'], [$wa, 'wa']] as $pair)
                                @php list($n, $kind) = $pair; @endphp
                                <td class="ad-nowrap">
                                    @if($n === '')
                                        <span class="text-muted">—</span>
                                    @else
                                        <span class="tabular">{{ $PL::styled($n, $f['style']) }}</span>
                                        @if(!$PL::isBdMobile($n))
                                            @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Check'])
                                        @endif
                                        <div class="pl-links">
                                            <a href="tel:{{ $PL::isBdMobile($n) ? '+88' . $n : $n }}" title="Call">Call</a>
                                            <a href="https://wa.me/{{ $PL::isBdMobile($n) ? '88' . $n : ltrim($n, '+') }}" target="_blank" rel="noopener noreferrer" title="Open a WhatsApp chat">WhatsApp</a>
                                            <button type="button" class="pl-link-btn" data-copy-one="{{ $PL::styled($n, $f['style']) }}">Copy</button>
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                            <td style="max-width:280px">
                                @if($r->batches)
                                    {{ $r->batches[0] }}@if(count($r->batches) > 1)<span class="ad-cell-sub" title="{{ implode(', ', $r->batches) }}"> +{{ count($r->batches) - 1 }} more</span>@endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="ad-nowrap tabular ad-cell-sub">{{ $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('j M Y') : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($items->firstItem()) }}–{{ number_format($items->lastItem()) }} of {{ number_format($items->total()) }}</span>
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

@section('admin_js')
<style>
    .pl-copy { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 20px; border-top: 1px solid var(--ad-border); background: var(--ad-subtle); }
    .pl-copy__actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .pl-copy__done { font-size: 13px; color: var(--ad-primary); font-weight: 500; }
    .pl-links { display: flex; gap: 10px; margin-top: 2px; font-size: 12px; }
    .pl-links a, .pl-link-btn { color: var(--ad-primary); }
    .pl-link-btn { border: 0; background: none; padding: 0; font-size: 12px; cursor: pointer; }
    .pl-link-btn:hover { text-decoration: underline; }
</style>
<script>
(function () {
    function copy(text, done) {
        var ok = function () { if (done) { done.textContent = 'Copied'; setTimeout(function () { done.textContent = ''; }, 2000); } };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(ok); return; }
        var t = document.createElement('textarea');
        t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); ok(); } catch (e) {}
        document.body.removeChild(t);
    }
    var all = document.getElementById('pl-numbers'), done = document.querySelector('.pl-copy__done');
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-copy]');
        if (b && all) {
            copy(b.dataset.copy === 'comma' ? all.value.split('\n').join(', ') : all.value, done);
            return;
        }
        var one = e.target.closest('[data-copy-one]');
        if (one) {
            copy(one.dataset.copyOne, null);
            one.textContent = 'Copied';
            setTimeout(function () { one.textContent = 'Copy'; }, 1500);
        }
    });
})();
</script>
@endsection
