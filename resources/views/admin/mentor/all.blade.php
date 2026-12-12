@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Mentors', 'crumbs' => ['Mentors' => null],
        'subtitle' => 'Mentor profiles, in the order the website shows them. To show mentors on the homepage, add them to a “Mentors” homepage section.'])
        @slot('actions')
            <a href="{{ url('/admin/add/mentor') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add mentor</a>
        @endslot
    @endcomponent

    <div class="cms-card flush">
        @if ($mentors->isEmpty())
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                <h3>No mentors yet</h3>
                <p>Add your first mentor profile.</p>
                <a href="{{ url('/admin/add/mentor') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add mentor</a>
            </div>
        @else
            <div class="cms-toolbar">
                <div class="cms-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" placeholder="Search by name or designation" data-filter="#mentor-table" aria-label="Search mentors">
                </div>
                <span class="cms-count"><span data-count-for="#mentor-table">{{ $mentors->count() }}</span> of {{ $mentors->count() }} mentors</span>
            </div>
            @php $ordering = \App\Mentor::hasSerial(); @endphp
            @if ($ordering)
                <form id="mentor-order" method="POST" action="{{ url('/admin/mentors/order') }}">@csrf</form>
                @if ($errors->has('serial') || collect($errors->keys())->contains(function ($k) { return strpos($k, 'serial.') === 0; }))
                    <div class="cms-error" style="padding:0 20px 12px">{{ collect($errors->all())->first() }}</div>
                @endif
            @endif
            <div class="cms-table-wrap">
                <table class="cms-table" id="mentor-table">
                    <thead><tr>@if ($ordering)<th style="width:150px">Order</th>@endif<th>Mentor</th><th>On homepage</th><th>Added</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($mentors as $m)
                            @php $used = $usage[$m->id] ?? []; @endphp
                            <tr data-order-row>
                                @if ($ordering)
                                    <td>
                                        <div class="mentor-order">
                                            <input type="number" form="mentor-order" name="serial[{{ $m->id }}]" value="{{ old('serial.' . $m->id, $m->serial) }}"
                                                min="1" max="9999" step="1" inputmode="numeric" class="form-control form-control-sm" aria-label="Order of {{ $m->name }}" placeholder="—">
                                            <button type="button" class="cms-icon-btn" data-move="-1" title="Move up" aria-label="Move {{ $m->name }} up"><i class="fas fa-arrow-up"></i></button>
                                            <button type="button" class="cms-icon-btn" data-move="1" title="Move down" aria-label="Move {{ $m->name }} down"><i class="fas fa-arrow-down"></i></button>
                                        </div>
                                    </td>
                                @endif
                                <td>
                                    <a href="{{ url('/admin/edit/mentor/' . $m->id) }}" class="cms-person" style="text-decoration:none">
                                        <span class="cms-avatar">
                                            {{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}@if ($m->image)<img src="{{ asset('uploads/mentor/' . $m->image) }}" alt="" loading="lazy" onerror="this.remove()">@endif
                                        </span>
                                        <span style="min-width:0">
                                            <span class="strong d-block">{{ $m->name }}</span>
                                            <span class="muted d-block">{{ \App\Support\RichText::plain($m->designation, 160) }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    @if ($used)
                                        <span class="cms-badge cms-badge-live" title="{{ implode(', ', $used) }}"><i class="fas fa-circle"></i> {{ count($used) === 1 ? $used[0] : count($used) . ' sections' }}</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td class="muted">{{ $m->created_at ? \Carbon\Carbon::parse($m->created_at)->format('d M Y') : '—' }}</td>
                                <td class="cms-col-actions">
                                    <div class="cms-actions">
                                        <a href="{{ url('/admin/edit/mentor/' . $m->id) }}" class="cms-icon-btn" title="Edit" aria-label="Edit {{ $m->name }}"><i class="fas fa-pen"></i></a>
                                        <form method="POST" action="{{ url('/admin/delete/mentor/' . $m->id) }}"
                                            data-confirm-title="Delete mentor?" data-confirm="“{{ $m->name }}” and their photo will be permanently deleted.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete {{ $m->name }}"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($ordering)
                <div class="mentor-order-bar" id="mentor-order-bar">
                    <span class="muted" id="mentor-order-note">Type a number (1 is shown first), or use the arrows, then save.</span>
                    <button type="submit" form="mentor-order" class="btn btn-primary" id="mentor-order-save" disabled><i class="fas fa-save"></i> Save order</button>
                </div>
            @endif
        @endif
    </div>
</div>
@include('admin.inc.cms-filter')
<style>
    .mentor-order { display: flex; align-items: center; gap: 4px; }
    .mentor-order input { width: 64px; text-align: center; font-variant-numeric: tabular-nums; }
    .mentor-order .cms-icon-btn { width: 28px; height: 28px; }
    .mentor-order-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; border-top: 1px solid #e5e7eb; flex-wrap: wrap; }
    .mentor-order-bar.is-dirty { position: sticky; bottom: 0; background: #fff; box-shadow: 0 -6px 16px rgba(16,24,40,.08); }
    tr.is-moved { background: #eaf8fd; transition: background .6s; }
</style>
<script>
(function () {
    var form = document.getElementById('mentor-order');
    if (!form) return;
    var body = document.querySelector('#mentor-table tbody'), save = document.getElementById('mentor-order-save'),
        bar = document.getElementById('mentor-order-bar'), note = document.getElementById('mentor-order-note');
    function dirty() {
        save.disabled = false;
        bar.classList.add('is-dirty');
        note.textContent = 'Order changed. Save to show it on the website.';
    }
    body.addEventListener('input', function (e) { if (e.target.form === form || e.target.getAttribute('form') === 'mentor-order') dirty(); });
    body.addEventListener('click', function (e) {
        var b = e.target.closest('[data-move]');
        if (!b) return;
        var row = b.closest('tr'), dir = +b.dataset.move;
        var sib = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
        while (sib && sib.style.display === 'none') sib = dir < 0 ? sib.previousElementSibling : sib.nextElementSibling;   // skip rows hidden by search
        if (!sib) return;
        body.insertBefore(row, dir < 0 ? sib : sib.nextElementSibling);
        // Arrows number every mentor 1, 2, 3… in the order now shown.
        [].slice.call(body.querySelectorAll('tr[data-order-row]')).forEach(function (r, i) { r.querySelector('input[name^="serial"]').value = i + 1; });
        row.classList.add('is-moved');
        setTimeout(function () { row.classList.remove('is-moved'); }, 700);
        b.focus();
        dirty();
    });
})();
</script>
@endsection
