@extends('layouts.register')
@section('content')
{{-- Course notices for the logged-in student. Text: Admin → CMS → Pages → Notices. Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">

@php
    $intro = $page['intro']; $guest = $page['guest']; $empty = $page['empty'];
    $link = function ($href) {
        $href = trim((string) $href);
        return \Illuminate\Support\Str::startsWith($href, '/') ? url($href) : ($href ?: '#');
    };
    $notices = $all->map(function ($n) use ($read) {
        $date = $n->updated_at ? \Carbon\Carbon::parse($n->updated_at) : null;
        return (object) [
            'id'     => $n->id,
            'course' => $n->batch_id === 'public' ? 'Everyone' : \App\Batchpackage::tidy($n->batch_name),
            'title'  => \App\Batchpackage::tidy($n->name),
            'text'   => trim((string) $n->notice),
            'date'   => $date,
            'new'    => !in_array($n->id, $read),
            'link'   => trim((string) $n->link) !== '',
        ];
    });
    $courses = $notices->pluck('course')->filter()->unique()->sort()->values();
    $newCount = $notices->where('new', true)->count();
    $icon = [
        'bell'  => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'lock'  => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
        'arrow' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    ];
    $svg = function ($name) use ($icon) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icon[$name] . '</svg>';
    };
@endphp

@include('website.partials.page_banner', ['title' => $page['banner']['title'] ?: 'Notices'])

<section class="sp-section sp-soft">
    <div class="container ed-container-expand">

        @if (!$loggedIn)
            {{-- Not logged in --}}
            <div class="sp-panel">
                <span class="sp-panel__icon">{!! $svg('lock') !!}</span>
                <h2>{{ $guest['heading'] }}</h2>
                @if ($guest['text'])<p>{{ $guest['text'] }}</p>@endif
                <div class="sp-panel__actions">
                    <a href="{{ route('student.login') }}" class="common-btn-design sp-btn">{{ $guest['login_text'] ?: 'Log in' }}
                        <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                    </a>
                    <a href="{{ route('student.register') }}" class="sp-btn-ghost">{{ $guest['register_text'] ?: 'Create an account' }}</a>
                </div>
            </div>

        @elseif ($notices->isEmpty())
            <div class="sp-panel">
                <span class="sp-panel__icon">{!! $svg('inbox') !!}</span>
                <h2>{{ $empty['heading'] }}</h2>
                @if ($empty['text'])<p>{{ $empty['text'] }}</p>@endif
                @if ($empty['button_text'])
                    <div class="sp-panel__actions">
                        <a href="{{ $link($empty['button_link']) }}" class="common-btn-design sp-btn">{{ $empty['button_text'] }}
                        <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                        </a>
                    </div>
                @endif
            </div>

        @else
            <div class="sp-toolbar-head">
                @include('website.partials.page_heading', $intro + ['highlight' => ''])
                <div class="sp-notice-summary">
                    <span class="sp-notice-summary__icon">{!! $svg('bell') !!}</span>
                    <div><strong>{{ $newCount }} new</strong><span>of {{ $notices->count() }} {{ \Illuminate\Support\Str::plural('notice', $notices->count()) }}</span></div>
                </div>
            </div>

            @if ($courses->count() > 1)
                <div class="sp-chips" role="group" aria-label="Show notices for">
                    <button type="button" class="is-active" data-course="" aria-pressed="true">All courses</button>
                    @foreach ($courses as $course)
                        <button type="button" data-course="{{ $course }}" aria-pressed="false">{{ $course }}</button>
                    @endforeach
                </div>
            @endif

            <ol class="sp-notices" id="noticeList">
                @foreach ($notices as $n)
                    <li id="notice-{{ $n->id }}" class="sp-notice {{ $n->new ? 'is-new' : '' }}" data-course="{{ $n->course }}">
                        <div class="sp-notice__date" aria-hidden="true">
                            @if ($n->date)
                                <strong>{{ $n->date->format('d') }}</strong><span>{{ $n->date->format('M Y') }}</span>
                            @endif
                        </div>
                        <div class="sp-notice__body">
                            <div class="sp-notice__meta">
                                @if ($n->new)<span class="sp-badge-new">New</span>@endif
                                @if ($n->course)<span class="sp-notice__course">{{ $n->course }}</span>@endif
                                @if ($n->date)<time datetime="{{ $n->date->toIso8601String() }}">{{ $n->date->format('d M Y, g:i A') }}</time>@endif
                            </div>
                            @if ($n->title)<h3>{{ $n->title }}</h3>@endif
                            <div class="sp-notice__text">{!! \App\Support\RichText::show($n->text) !!}</div>
                        </div>
                        @if ($n->link)
                            <a href="{{ route('notice', $n->id) }}" class="sp-notice__open">Check now {!! $svg('arrow') !!}<span class="sr-only"> {{ $n->title ?: 'notice' }}</span></a>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>

<script>
(function () {
    var chips = document.querySelectorAll('.sp-chips button');
    if (!chips.length) return;
    var items = document.querySelectorAll('#noticeList > li');
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var course = chip.getAttribute('data-course');
            chips.forEach(function (c) { c.classList.toggle('is-active', c === chip); c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
            items.forEach(function (li) { li.hidden = course !== '' && li.getAttribute('data-course') !== course; });
        });
    });
})();
</script>
@endsection
