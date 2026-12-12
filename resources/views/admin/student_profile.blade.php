@extends('layouts.admin')
{{-- Edit a student's profile (admin). Mobile and e-mail are sign-in names; the server refuses a change to one
     that another student already uses. The password is optional and never shown. --}}
@php
    $displayName = $s->name ?: 'Student #' . $s->id;
    $v = function ($col) use ($s) { return old($col, $s->$col); };
    $err = function ($col) use ($errors) { return $errors->has($col) ? ' is-invalid' : ''; };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Edit profile',
        'sub' => $displayName . ' · #' . $s->id . ($s->student_id ? ' · ' . $s->student_id : ''),
    ])
        <a href="{{ route('admin.student', $s->id) }}" class="btn btn-secondary btn-sm">Back to profile</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ url('/admin/updateProfile/user/' . $s->id) }}" class="ad-form" autocomplete="off" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-contact">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-contact">Name and sign-in</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="p-name">Name</label>
                            <input id="p-name" name="name" type="text" maxlength="255" required class="form-control{{ $err('name') }}" value="{{ $v('name') }}">
                            @if($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="p-mobile">Mobile</label>
                                <input id="p-mobile" name="mobile" type="tel" maxlength="20" required class="form-control{{ $err('mobile') }}" value="{{ $v('mobile') }}" aria-describedby="p-mobile-help">
                                <small id="p-mobile-help" class="form-text text-muted">The student signs in with this.</small>
                                @if($errors->has('mobile'))<div class="invalid-feedback">{{ $errors->first('mobile') }}</div>@endif
                            </div>
                            <div class="form-group col-md-6">
                                <label for="p-wa">WhatsApp <span class="text-muted">(optional)</span></label>
                                <input id="p-wa" name="whatsapp_number" type="tel" maxlength="20" class="form-control{{ $err('whatsapp_number') }}" value="{{ $v('whatsapp_number') }}">
                                @if($errors->has('whatsapp_number'))<div class="invalid-feedback">{{ $errors->first('whatsapp_number') }}</div>@endif
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="p-email">E-mail <span class="text-muted">(optional)</span></label>
                            <input id="p-email" name="email" type="email" maxlength="255" class="form-control{{ $err('email') }}" value="{{ $v('email') }}">
                            <small class="form-text text-muted">Can also be used to sign in.</small>
                            @if($errors->has('email'))<div class="invalid-feedback">{{ $errors->first('email') }}</div>@endif
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-pro">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-pro">Professional</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="p-pos">Position</label>
                                <input id="p-pos" name="position" type="text" maxlength="50" list="positions" class="form-control{{ $err('position') }}" value="{{ $v('position') }}">
                                <datalist id="positions"><option value="Doctor"><option value="Student"><option value="Student (Final Year)"></datalist>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="p-level">Level</label>
                                <input id="p-level" name="levell" type="text" maxlength="255" list="levels" class="form-control" value="{{ $v('levell') }}">
                                <datalist id="levels"><option value="1st Prof"><option value="2nd Prof"><option value="3rd Prof"><option value="Final Prof"></datalist>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="p-bmdc">BMDC no.</label>
                                <input id="p-bmdc" name="BMDC" type="text" maxlength="255" class="form-control" value="{{ $v('BMDC') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="p-qual">Qualification</label>
                                <input id="p-qual" name="qualification" type="text" maxlength="255" class="form-control" value="{{ $v('qualification') }}">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-8 mb-md-0">
                                <label for="p-med">Medical / dental college</label>
                                <input id="p-med" name="medical" type="text" maxlength="255" class="form-control" value="{{ $v('medical') }}">
                            </div>
                            <div class="form-group col-md-4 mb-0">
                                <label for="p-session">Session</label>
                                <input id="p-session" name="sessionn" type="text" maxlength="255" class="form-control" value="{{ $v('sessionn') }}" placeholder="e.g. 2018-19">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-personal">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-personal">Personal</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="p-gender">Gender</label>
                                <select id="p-gender" name="gender" class="form-control{{ $err('gender') }}">
                                    <option value="">Not set</option>
                                    @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $g => $label)
                                        <option value="{{ $g }}" @if(strtolower((string) $v('gender')) === $g) selected @endif>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="p-birth">Date of birth</label>
                                <input id="p-birth" name="birth" type="text" maxlength="255" class="form-control" value="{{ $v('birth') }}" placeholder="dd/mm/yyyy" data-picker="date">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="p-country">Country</label>
                                <input id="p-country" name="country" type="text" maxlength="255" class="form-control" value="{{ $v('country') }}">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="p-address">Address</label>
                            <input id="p-address" name="address" type="text" maxlength="255" class="form-control" value="{{ $v('address') }}">
                        </div>
                    </div>
                </section>
            </div>

            <div>
                <section class="ad-card" aria-labelledby="sec-pass">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-pass">Password</h2></div>
                    <div class="ad-card__body">
                        <p class="ad-cell-sub">Leave empty to keep the current password.</p>
                        <div class="form-group">
                            <label for="p-pass">New password</label>
                            <input id="p-pass" name="password" type="password" minlength="6" maxlength="100" autocomplete="new-password" class="form-control{{ $err('password') }}">
                            @if($errors->has('password'))<div class="invalid-feedback">{{ $errors->first('password') }}</div>@endif
                        </div>
                        <div class="form-group">
                            <label for="p-pass2">Repeat new password</label>
                            <input id="p-pass2" name="password_confirmation" type="password" maxlength="100" autocomplete="new-password" class="form-control">
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="p-show">
                            <label class="custom-control-label" for="p-show">Show password</label>
                        </div>
                    </div>
                </section>

                <section class="ad-card ad-form-actions" aria-label="Save">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">Save changes</button>
                        <a href="{{ route('admin.student', $s->id) }}" class="btn btn-secondary btn-block">Cancel</a>
                        <p class="ad-cell-sub mt-2 mb-0">Changes are recorded in the activity log (the password itself is not).</p>
                    </div>
                </section>
            </div>
        </div>
    </form>
@endsection

@section('admin_js')
    <script>
        document.getElementById('p-show').addEventListener('change', function () {
            var t = this.checked ? 'text' : 'password';
            document.getElementById('p-pass').type = t;
            document.getElementById('p-pass2').type = t;
        });
    </script>
@endsection
