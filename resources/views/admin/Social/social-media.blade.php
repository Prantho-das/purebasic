@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php
    $meta = [
        'facebook'  => ['icon' => 'fa-facebook-f', 'color' => '#1877f2', 'ph' => 'https://facebook.com/yourpage'],
        'twitter'   => ['icon' => 'fa-twitter',    'color' => '#1d9bf0', 'ph' => 'https://x.com/yourhandle'],
        'instagram' => ['icon' => 'fa-instagram',  'color' => '#e1306c', 'ph' => 'https://instagram.com/yourhandle'],
        'youtube'   => ['icon' => 'fa-youtube',    'color' => '#ff0000', 'ph' => 'https://youtube.com/@yourchannel'],
    ];
    $filled = count(array_filter($settings));
@endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Social Media', 'crumbs' => ['Social Media' => null],
        'subtitle' => 'Profile links shown as icons in the website header. Leave a field empty to hide that icon.'])
    @endcomponent

    <form method="POST" action="{{ route('admin.social-media.update') }}">
        @csrf
        <div class="row">
            <div class="col-xl-8">
                <div class="cms-card flush">
                    <div class="cms-card-head">
                        <h2 class="cms-card-title"><i class="fas fa-share-alt"></i> Profiles</h2>
                        <span class="cms-count">{{ $filled }} of {{ count($socialTypes) }} connected</span>
                    </div>
                    @foreach ($socialTypes as $type)
                        @php
                            $m = $meta[$type] ?? ['icon' => 'fa-link', 'color' => '#667085', 'ph' => 'https://'];
                            $value = old('links.' . $type, $settings[$type] ?? '');
                            $key = 'links.' . $type;
                        @endphp
                        <div class="cms-section-row" style="align-items:flex-start">
                            <span class="cms-tile-icon" style="color:{{ $m['color'] }};margin-top:22px"><i class="fab {{ $m['icon'] }}" aria-hidden="true"></i></span>
                            <div class="flex-grow-1" style="min-width:0">
                                <label for="link-{{ $type }}" class="cms-label">{{ ucfirst($type) }}</label>
                                <div class="d-flex" style="gap:6px">
                                    <input type="url" id="link-{{ $type }}" name="links[{{ $type }}]" value="{{ $value }}"
                                        class="form-control {{ $errors->has($key) ? 'is-invalid' : '' }}" placeholder="{{ $m['ph'] }}">
                                    @if (!empty($settings[$type]))
                                        <a href="{{ $settings[$type] }}" target="_blank" rel="noopener" class="cms-icon-btn" style="height:38px;width:38px" title="Open link" aria-label="Open {{ ucfirst($type) }} link"><i class="fas fa-external-link-alt"></i></a>
                                    @endif
                                </div>
                                @if ($errors->has($key))<div class="cms-error">{{ $errors->first($key) }}</div>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-xl-4">
                <div class="cms-card">
                    <h2 class="cms-card-title"><i class="fas fa-eye"></i> How it looks</h2>
                    <p class="cms-card-desc">Icons shown in the website header.</p>
                    <div class="d-flex flex-wrap" style="gap:10px">
                        @foreach ($socialTypes as $type)
                            @php $m = $meta[$type] ?? ['icon' => 'fa-link', 'color' => '#667085']; $on = !empty($settings[$type]); @endphp
                            <span title="{{ ucfirst($type) }}{{ $on ? '' : ' (hidden)' }}" style="width:40px;height:40px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--cms-border);background:{{ $on ? $m['color'] : 'var(--cms-subtle)' }};color:{{ $on ? '#fff' : 'var(--cms-faint)' }}">
                                <i class="fab {{ $m['icon'] }}" aria-hidden="true"></i>
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="cms-savebar">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save links</button>
        </div>
    </form>
</div>
@endsection
