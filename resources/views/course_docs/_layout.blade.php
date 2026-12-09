{{-- Standalone page for class schedules and course content (course cards link here). Printable. --}}
@php
    $siteLogo = function_exists('get_business_setting') ? get_business_setting('site_logo') : null;
    $logo = $siteLogo ? asset('storage/' . $siteLogo) : asset('contents/website/tak/images/logo-wide.png');
    $pageTitle = $doc->heading ?: $doc->title;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }} · Pure Basic</title>
    @if($preview)<meta name="robots" content="noindex, nofollow">@endif
    <link rel="icon" href="{{ asset('contents/website/tak/images/favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #0e2a47; --primary: #0378a6; --primary-dark: #02628a; --accent: #02b3e4; --soft: #eaf8fd;
            --bg: #f3f6f9; --surface: #fff; --border: #e3e8ef; --text: #0e2a47; --text-2: #344054; --muted: #5b6675;
            --live: #b54708; --live-soft: #fff4e5; --exam: #6941c6; --exam-soft: #f4f0ff; --now: #067647; --now-soft: #ecfdf3;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text-2); font: 15px/1.6 Inter, 'Hind Siliguri', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; -webkit-font-smoothing: antialiased; }
        a { color: var(--primary); }
        .wrap { max-width: 920px; margin: 0 auto; padding: 0 20px; }
        .preview-bar { background: #fffaeb; color: #b54708; border-bottom: 1px solid #fedf89; font-size: 14px; padding: 8px 0; text-align: center; }
        .top { background: linear-gradient(135deg, var(--navy) 0%, #12355a 55%, var(--primary) 130%); color: #fff; padding: 22px 0 30px; }
        .top__bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 22px; }
        .top__logo img { height: 34px; width: auto; display: block; background: #fff; padding: 4px 8px; border-radius: 6px; }
        .top h1 { margin: 0; font-size: clamp(22px, 3.6vw, 30px); line-height: 1.25; font-weight: 700; color: #fff; letter-spacing: -.01em; }
        .top__sub { margin: 8px 0 0; color: #c9d6e3; font-size: 15px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; border-radius: 8px; padding: 9px 16px; font: 600 14px/1.2 Inter, system-ui, sans-serif; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn svg { width: 16px; height: 16px; flex: none; }
        .btn--light { background: rgba(255,255,255,.12); color: #fff; border-color: rgba(255,255,255,.28); }
        .btn--light:hover { background: rgba(255,255,255,.2); }
        .btn--primary { background: var(--primary); color: #fff; }
        .btn--primary:hover { background: var(--primary-dark); }
        .btn--ghost { background: var(--surface); color: var(--primary); border-color: var(--border); }
        .btn--ghost:hover { border-color: var(--primary); }
        .btn:focus-visible { outline: 3px solid rgba(2,179,228,.45); outline-offset: 2px; }
        main { padding: 24px 0 48px; }
        .intro { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 18px 22px; margin-bottom: 20px; }
        .rich > :first-child { margin-top: 0; } .rich > :last-child { margin-bottom: 0; }
        .rich h3 { font-size: 17px; color: var(--text); margin: 16px 0 6px; } .rich h4 { font-size: 15px; color: var(--text); margin: 14px 0 4px; }
        .rich table { border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 14px; } .rich td, .rich th { border: 1px solid var(--border); padding: 6px 8px; text-align: left; }
        .rich blockquote { margin: 10px 0; padding: 8px 14px; border-left: 3px solid var(--accent); background: var(--soft); border-radius: 0 6px 6px 0; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 18px 22px; margin-bottom: 14px; page-break-inside: avoid; break-inside: avoid; }
        .drive { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; margin-bottom: 20px; }
        .drive__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border); }
        .drive__head strong { color: var(--text); font-weight: 600; }
        .drive iframe { display: block; width: 100%; height: min(78vh, 900px); border: 0; background: var(--bg); }
        .foot { color: var(--muted); font-size: 13px; text-align: center; padding: 8px 0 32px; }
        @media (max-width: 600px) { .wrap { padding: 0 14px; } .card, .intro { padding: 16px; } .top__bar .btn span { display: none; } }
        @media print {
            body { background: #fff; font-size: 12px; }
            .top { background: none; color: var(--text); padding: 0 0 8px; border-bottom: 2px solid var(--text); }
            .top h1 { color: var(--text); } .top__sub { color: var(--muted); }
            .top__logo img { padding: 0; }
            .no-print, .preview-bar, .drive iframe { display: none !important; }
            .card, .intro { border-color: #ccc; border-radius: 6px; padding: 10px 14px; margin-bottom: 8px; }
            main { padding-top: 12px; }
            a { color: inherit; text-decoration: none; }
        }
        @yield('css')
    </style>
</head>
<body>
@if($preview)
    <div class="preview-bar" role="status">Draft preview: only signed-in admins can see this page. Publish it in the admin to share it.</div>
@endif
<header class="top">
    <div class="wrap">
        <div class="top__bar">
            <a class="top__logo" href="{{ url('/') }}"><img src="{{ $logo }}" alt="Pure Basic"></a>
            <button type="button" class="btn btn--light no-print" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><path d="M6 14h12v7H6z"/></svg>
                <span>Print</span>
            </button>
        </div>
        <h1>{{ $pageTitle }}</h1>
        @hasSection('sub')<p class="top__sub">@yield('sub')</p>@endif
    </div>
</header>
<main>
    <div class="wrap">
        @if($doc->intro)
            <div class="intro rich">{!! $doc->intro !!}</div>
        @endif
        @yield('body')
    </div>
</main>
<p class="foot">Pure Basic · <a href="{{ url('/') }}">purebasic.com.bd</a></p>
</body>
</html>
