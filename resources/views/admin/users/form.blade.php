@extends('layouts.admin')
{{-- Add or edit an admin account. The password is bcrypt-hashed and never shown or logged. --}}
@php
    $editing = (bool) $u->id;
    $err = function ($col) use ($errors) { return $errors->has($col) ? ' is-invalid' : ''; };
    $currentRole = old('role', $editing ? \App\Support\AdminAccess::roleOf($u) : '');
    $self = $editing && $u->id === Auth::id();
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit admin' : 'Add admin',
        'sub' => $editing ? $u->email . ($u->disabled_at ? ' · switched off' : '') : 'They sign in at /login with this e-mail',
    ])
        <a href="{{ url('/admin/all/user') }}" class="btn btn-secondary btn-sm">Back to admin users</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? route('admin.users.update', $u->id) : url('/admin/store/user') }}" class="ad-form" autocomplete="off" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-who">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-who">Account</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="u-name">Name</label>
                            <input id="u-name" name="name" type="text" maxlength="255" required class="form-control{{ $err('name') }}" value="{{ old('name', $u->name) }}">
                            @if($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
                        </div>
                        <div class="form-group mb-0">
                            <label for="u-email">E-mail</label>
                            <input id="u-email" name="email" type="email" maxlength="255" required class="form-control{{ $err('email') }}" value="{{ old('email', $u->email) }}" aria-describedby="u-email-help">
                            <small id="u-email-help" class="form-text text-muted">Used to sign in.</small>
                            @if($errors->has('email'))<div class="invalid-feedback">{{ $errors->first('email') }}</div>@endif
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-role">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-role">Role</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group mb-0">
                            <label for="u-role">What they can do</label>
                            <select id="u-role" name="role" class="form-control{{ $err('role') }}" @if($self) disabled @endif aria-describedby="u-role-help">
                                @if(!$editing)<option value="">Choose a role</option>@endif
                                @foreach($roles as $slug => $label)
                                    <option value="{{ $slug }}" @if($currentRole === $slug) selected @endif>{{ $label }}{{ $slug === \App\Support\AdminAccess::SUPER ? ' — everything, including admin users and roles' : '' }}</option>
                                @endforeach
                            </select>
                            @if($self)<input type="hidden" name="role" value="{{ $currentRole }}">@endif
                            <small id="u-role-help" class="form-text text-muted">
                                @if($self) You can’t change your own role. @endif
                                <a href="{{ url('/admin/roles') }}">See what each role allows</a>
                            </small>
                            @if($errors->has('role'))<div class="invalid-feedback d-block">{{ $errors->first('role') }}</div>@endif
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-pw">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-pw">{{ $editing ? 'New password' : 'Password' }}</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-md-0">
                                <label for="u-pw">{{ $editing ? 'New password' : 'Password' }} @if($editing)<span class="text-muted">(leave empty to keep)</span>@endif</label>
                                <input id="u-pw" name="password" type="password" minlength="8" autocomplete="new-password" class="form-control{{ $err('password') }}" @if(!$editing) required @endif>
                                <small class="form-text text-muted">At least 8 characters.</small>
                                @if($errors->has('password'))<div class="invalid-feedback">{{ $errors->first('password') }}</div>@endif
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label for="u-pw2">Repeat it</label>
                                <input id="u-pw2" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div>
                <section class="ad-card ad-form-actions" aria-label="Save">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save changes' : 'Add admin' }}</button>
                        <a href="{{ url('/admin/all/user') }}" class="btn btn-secondary btn-block">Cancel</a>
                    </div>
                </section>
                @if($editing)
                    <section class="ad-card" aria-labelledby="sec-hist">
                        <div class="ad-card__head"><h2 class="ad-card__title" id="sec-hist">History</h2></div>
                        <dl class="ad-dl">
                            <dt>Added</dt><dd>{{ $u->created_at ? $u->created_at->format('j M Y') : '—' }}</dd>
                            <dt>Last sign-in</dt><dd>{{ !empty($last[$u->id]['login']) ? \Carbon\Carbon::parse($last[$u->id]['login'])->format('j M Y, g:i a') : '—' }}</dd>
                            <dt>Last activity</dt><dd>{{ !empty($last[$u->id]['activity']) ? \Carbon\Carbon::parse($last[$u->id]['activity'])->format('j M Y, g:i a') : '—' }}</dd>
                        </dl>
                        <div class="ad-card__body pt-0"><a href="{{ url('/admin/activity?user=' . $u->id) }}">Everything {{ $self ? 'you' : $u->name }} did →</a></div>
                    </section>
                @endif
            </div>
        </div>
    </form>
@endsection
