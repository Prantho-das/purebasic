@extends('layouts.admin')
{{-- Add or edit a role: one row per sidebar module, View (open its pages) and Manage (change data there).
     Manage includes View. Pages a role can't open are hidden from its sidebar and refused by the server. --}}
@php
    $editing = (bool) $role;
    $have = old('perms', $have);
    $on = function ($p) use ($have) { return in_array($p, $have, true); };
    $err = function ($col) use ($errors) { return $errors->has($col) ? ' is-invalid' : ''; };
    $groups = \App\Support\AdminAccess::moduleGroups();
    $viewOnly = \App\Support\AdminAccess::VIEW_ONLY;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit role' : 'Add role',
        'sub' => $editing ? $role->name . ' · used by ' . $userCount . ' ' . str_plural('account', $userCount) : 'Choose what admins with this role can open and change',
    ])
        <a href="{{ url('/admin/roles') }}" class="btn btn-secondary btn-sm">Back to roles</a>
    @endcomponent

    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ $editing ? route('admin.roles.update', $role->id) : route('admin.roles.store') }}" class="ad-form" novalidate data-role-form>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-name">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-name">Name</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-5 mb-md-0">
                                <label for="r-name">Role name</label>
                                <input id="r-name" name="name" type="text" maxlength="80" required class="form-control{{ $err('name') }}" value="{{ old('name', $editing ? $role->name : '') }}" placeholder="e.g. Accounts">
                                @if($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
                            </div>
                            <div class="form-group col-md-7 mb-0">
                                <label for="r-desc">Description <span class="text-muted">(optional)</span></label>
                                <input id="r-desc" name="description" type="text" maxlength="255" class="form-control{{ $err('description') }}" value="{{ old('description', $editing ? $role->description : '') }}" placeholder="Who it is for">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-perm">
                    <div class="ad-card__head">
                        <h2 class="ad-card__title" id="sec-perm">Permissions</h2>
                        <div class="ad-card__tools">
                            <button type="button" class="btn btn-secondary btn-sm" data-perm-all="view">View all</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-perm-all="manage">Manage all</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-perm-all="none">Clear</button>
                        </div>
                    </div>
                    <div class="ad-table-wrap">
                        <table class="ad-table ad-perm-table">
                            <thead>
                            <tr>
                                <th>Module</th>
                                <th class="text-center" style="width:110px">View</th>
                                <th class="text-center" style="width:110px">Manage</th>
                            </tr>
                            </thead>
                            @foreach($groups as $g)
                                <tbody>
                                <tr class="ad-perm-group"><th colspan="3" scope="colgroup">{{ $g['label'] }}</th></tr>
                                @foreach($g['modules'] as $key => $title)
                                    <tr data-perm-row>
                                        <th scope="row" class="font-weight-normal">{{ $title }}</th>
                                        <td class="text-center">
                                            <input type="checkbox" name="perms[]" value="{{ $key }}.view" data-perm="view" aria-label="View {{ $title }}" @if($on($key . '.view') || $on($key . '.manage')) checked @endif>
                                        </td>
                                        <td class="text-center">
                                            @if(in_array($key, $viewOnly, true))
                                                <span class="text-muted" title="Nothing to change here">—</span>
                                            @else
                                                <input type="checkbox" name="perms[]" value="{{ $key }}.manage" data-perm="manage" aria-label="Manage {{ $title }}" @if($on($key . '.manage')) checked @endif>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-extra">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-extra">Extra abilities</h2></div>
                    <div class="ad-card__body">
                        @foreach(\App\Support\AdminAccess::ABILITIES as $perm => $label)
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="ab-{{ $loop->index }}" name="perms[]" value="{{ $perm }}" @if($on($perm)) checked @endif>
                                <label class="custom-control-label" for="ab-{{ $loop->index }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <small class="form-text text-muted mb-0">Admin users and roles are for super admins only.</small>
                    </div>
                </section>
            </div>
            <div>
                <section class="ad-card ad-form-actions" aria-label="Save">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save role' : 'Add role' }}</button>
                        <a href="{{ url('/admin/roles') }}" class="btn btn-secondary btn-block">Cancel</a>
                        <p class="ad-cell-sub mt-3 mb-0">View opens a module’s pages. Manage also allows adding, editing and deleting there.</p>
                    </div>
                </section>
            </div>
        </div>
    </form>
@endsection

@section('admin_js')
<script>
(function () {
    var form = document.querySelector('[data-role-form]');
    if (!form) return;
    // Manage needs View: ticking Manage ticks View; unticking View unticks Manage.
    form.addEventListener('change', function (e) {
        var box = e.target, row = box.closest('[data-perm-row]');
        if (!row) return;
        var view = row.querySelector('[data-perm="view"]'), manage = row.querySelector('[data-perm="manage"]');
        if (box === manage && manage.checked) view.checked = true;
        if (box === view && !view.checked && manage) manage.checked = false;
    });
    form.querySelectorAll('[data-perm-all]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-perm-all');
            form.querySelectorAll('[data-perm-row]').forEach(function (row) {
                var view = row.querySelector('[data-perm="view"]'), manage = row.querySelector('[data-perm="manage"]');
                if (mode === 'none') { view.checked = false; if (manage) manage.checked = false; }
                if (mode === 'view') { view.checked = true; }
                if (mode === 'manage') { view.checked = true; if (manage) manage.checked = true; }
            });
        });
    });
})();
</script>
@endsection
