@extends('layouts.admin')
{{-- Your own admin account: name and password. Role and e-mail are changed by a super admin. --}}
@php($err = function ($col) use ($errors) { return $errors->has($col) ? ' is-invalid' : ''; })
@section('content')
    @component('admin.components.page-header', [
        'title' => 'My account',
        'sub' => $u->email . ' · ' . \App\Support\AdminAccess::roleName($u->role),
    ])
        <a href="{{ url('/admin/activity?user=' . $u->id) }}" class="btn btn-secondary btn-sm">My activity</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ route('admin.account.update') }}" class="ad-form" autocomplete="off" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-name">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-name">Name</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group mb-0">
                            <label for="a-name">Name</label>
                            <input id="a-name" name="name" type="text" maxlength="255" required class="form-control{{ $err('name') }}" value="{{ old('name', $u->name) }}">
                            @if($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
                        </div>
                    </div>
                </section>
                <section class="ad-card" aria-labelledby="sec-pw">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-pw">Change password</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="a-cur">Current password</label>
                            <input id="a-cur" name="current_password" type="password" autocomplete="current-password" class="form-control{{ $err('current_password') }}">
                            @if($errors->has('current_password'))<div class="invalid-feedback">{{ $errors->first('current_password') }}</div>@endif
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-md-0">
                                <label for="a-pw">New password</label>
                                <input id="a-pw" name="password" type="password" minlength="8" autocomplete="new-password" class="form-control{{ $err('password') }}">
                                <small class="form-text text-muted">At least 8 characters. Leave empty to keep.</small>
                                @if($errors->has('password'))<div class="invalid-feedback">{{ $errors->first('password') }}</div>@endif
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label for="a-pw2">Repeat it</label>
                                <input id="a-pw2" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
                            </div>
                        </div>
                    </div>
                </section>
            </div>
            <div>
                <section class="ad-card ad-form-actions" aria-label="Save">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">Save changes</button>
                    </div>
                </section>
            </div>
        </div>
    </form>
@endsection
