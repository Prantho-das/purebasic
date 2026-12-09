@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php $logo = $settings['site_logo'] ?? ''; @endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Site Settings', 'crumbs' => ['Site Settings' => null],
        'subtitle' => 'Your brand and contact details, used in the website header and footer.'])
    @endcomponent

    <form method="POST" action="{{ route('admin.site-settings.update') }}" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-xl-8">
                <div class="cms-card">
                    <h2 class="cms-card-title"><i class="fas fa-image"></i> Logo</h2>
                    <p class="cms-card-desc">Shown in the header and footer of every page.</p>
                    <div class="cms-image">
                        <div class="cms-image-preview" id="logo-preview" style="flex-basis:180px;height:84px;background:var(--cms-subtle)">
                            @if ($logo)<img src="{{ asset('storage/' . $logo) }}" alt="Current logo" style="object-fit:contain;padding:8px">@else<i class="far fa-image"></i>@endif
                        </div>
                        <div class="cms-image-body">
                            <input type="file" name="site_logo" accept="image/*" data-preview="#logo-preview" aria-label="Logo">
                            <div class="cms-hint">PNG or SVG with a transparent background works best. Up to 2 MB.{{ $logo ? ' Leave empty to keep the current logo.' : '' }}</div>
                            @if ($errors->has('site_logo'))<div class="cms-error">{{ $errors->first('site_logo') }}</div>@endif
                        </div>
                    </div>
                </div>

                <div class="cms-card">
                    <h2 class="cms-card-title"><i class="fas fa-address-card"></i> Contact details</h2>
                    <p class="cms-card-desc">How visitors can reach you.</p>
                    <div class="row">
                        <div class="col-md-6 cms-field">
                            <label for="site_phone">Phone number</label>
                            <div class="cms-input-icon">
                                <i class="fas fa-phone" aria-hidden="true"></i>
                                <input type="tel" id="site_phone" name="site_phone" maxlength="20" value="{{ old('site_phone', $settings['site_phone'] ?? '') }}"
                                    class="form-control {{ $errors->has('site_phone') ? 'is-invalid' : '' }}" placeholder="+880 1XXX-XXXXXX">
                            </div>
                            @if ($errors->has('site_phone'))<div class="cms-error">{{ $errors->first('site_phone') }}</div>@endif
                        </div>
                        <div class="col-md-6 cms-field">
                            <label for="site_email">Email address</label>
                            <div class="cms-input-icon">
                                <i class="fas fa-envelope" aria-hidden="true"></i>
                                <input type="email" id="site_email" name="site_email" maxlength="100" value="{{ old('site_email', $settings['site_email'] ?? '') }}"
                                    class="form-control {{ $errors->has('site_email') ? 'is-invalid' : '' }}" placeholder="info@purebasic.com.bd">
                            </div>
                            @if ($errors->has('site_email'))<div class="cms-error">{{ $errors->first('site_email') }}</div>@endif
                        </div>
                        <div class="col-12 cms-field mb-0">
                            <label for="site_description">Short description</label>
                            <textarea id="site_description" name="site_description" rows="3" maxlength="500"
                                class="form-control {{ $errors->has('site_description') ? 'is-invalid' : '' }}"
                                placeholder="One or two sentences about your institution.">{{ old('site_description', $settings['site_description'] ?? '') }}</textarea>
                            <div class="cms-hint d-flex justify-content-between">
                                <span>Shown in the website footer.</span>
                                <span><span id="desc-count">0</span>/500</span>
                            </div>
                            @if ($errors->has('site_description'))<div class="cms-error">{{ $errors->first('site_description') }}</div>@endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="cms-card">
                    <h2 class="cms-card-title"><i class="fas fa-eye"></i> Footer preview</h2>
                    <p class="cms-card-desc">Roughly how the details appear on the website.</p>
                    <div style="background:#101828;color:#d0d5dd;border-radius:8px;padding:18px;font-size:13px">
                        @if ($logo)<img src="{{ asset('storage/' . $logo) }}" alt="" style="max-height:40px;max-width:160px;margin-bottom:12px">@endif
                        <p class="mb-3" style="color:#d0d5dd">{{ $settings['site_description'] ?: 'No description yet.' }}</p>
                        <div><i class="fas fa-phone mr-2" style="color:#98a2b3"></i>{{ $settings['site_phone'] ?: '—' }}</div>
                        <div class="mt-1"><i class="fas fa-envelope mr-2" style="color:#98a2b3"></i>{{ $settings['site_email'] ?: '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="cms-savebar">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save settings</button>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var t = document.getElementById('site_description'), c = document.getElementById('desc-count');
    function upd() { c.textContent = t.value.length; }
    t.addEventListener('input', upd); upd();
});
</script>
@endsection
