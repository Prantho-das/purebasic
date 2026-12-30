@extends('layouts.register')
@section('title', 'Practice exams - Pure Basic')
@section('content')
{{-- The practice exams this student may take, by subject and chapter (PracticeExamController). --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
@php($PE = \App\Support\PracticeExams::class)
@php($groups = $exams->groupBy(function ($e) { return ($e->subject_name ? str_replace('_', ' ', $e->subject_name) : 'General') . '|' . ($e->chapter_name ?: ''); }))

@include('website.partials.page_banner', ['title' => 'Practice exams'])

<section class="sp-section sp-soft">
    <div class="container ed-container-expand px-wrap">
        @if (session('error'))<div class="px-alert px-alert--error" role="alert">{{ session('error') }}</div>@endif

        <p class="px-lead">Timed practice with negative marking. Take each exam as often as you like: every attempt is saved with its answers.</p>

        @if ($subjects->count() > 1)
            <div class="sp-chips" role="group" aria-label="Subject">
                <a href="{{ route('practice.index') }}" class="{{ $subject === null ? 'is-active' : '' }}" @if($subject === null) aria-current="page" @endif>All subjects</a>
                @foreach ($subjects as $s)
                    <a href="{{ route('practice.index', ['subject' => $s['id']]) }}" class="{{ $subject === $s['id'] ? 'is-active' : '' }}" @if($subject === $s['id']) aria-current="page" @endif>{{ $s['name'] }}</a>
                @endforeach
            </div>
        @endif

        @if ($exams->isEmpty())
            <div class="sp-panel">
                <h2>No practice exams for you yet</h2>
                <p>Practice exams appear here when they are opened for all students or for your courses.</p>
            </div>
        @else
            @foreach ($groups as $key => $list)
                @php([$subjectName, $chapterName] = explode('|', $key))
                <h2 class="px-group">{{ $subjectName }}@if ($chapterName !== '')<span> · {{ $chapterName }}</span>@endif</h2>
                <div class="px-list">
                    @foreach ($list as $e)
                        @php($m = $mine[$e->id] ?? null)
                        <a class="px-card" href="{{ route('practice.show', $e->id) }}">
                            <div class="px-card__main">
                                <h3>{{ $e->title }}</h3>
                                <p class="px-meta">{{ (int) ($counts[$e->id] ?? 0) }} questions · {{ $e->duration_minutes }} min
                                    @if ((float) $e->sba_negative > 0 || (float) $e->mcq_negative > 0) · negative marking @endif</p>
                            </div>
                            <div class="px-card__side">
                                @if ($m)
                                    <span class="px-best">Best {{ $PE::num($m->best) }}%</span>
                                    <span class="px-tries">{{ $m->n }} {{ str_plural('attempt', $m->n) }}</span>
                                @else
                                    <span class="px-new">Not taken yet</span>
                                @endif
                                <span class="px-go">Open <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>
</section>

<style>
    .px-wrap { max-width: 960px; }
    .px-lead { color: #475467; margin-bottom: 18px; }
    .px-group { font-size: 19px; font-weight: 700; color: #0f172a; margin: 26px 0 12px; }
    .px-group span { font-weight: 500; color: #475467; }
    .px-list { display: grid; gap: 10px; }
    .px-card { display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; padding: 16px 18px; color: inherit; text-decoration: none; transition: border-color .15s, box-shadow .15s; }
    .px-card:hover { border-color: #0378a6; box-shadow: 0 4px 16px rgba(3,120,166,.08); color: inherit; text-decoration: none; }
    .px-card h3 { font-size: 17px; margin: 0 0 4px; color: #101828; }
    .px-meta { margin: 0; color: #667085; font-size: 14px; }
    .px-card__side { display: flex; align-items: center; gap: 14px; white-space: nowrap; }
    .px-best { font-weight: 700; color: #067647; }
    .px-tries, .px-new { color: #667085; font-size: 14px; }
    .px-go { color: #0378a6; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; }
    .px-alert { border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; }
    .px-alert--error { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
    .sp-chips a { display: inline-flex; align-items: center; min-height: 40px; padding: 0 16px; border: 1px solid var(--sp-line, #e4e7ec); border-radius: 999px; background: #fff; color: var(--sp-navy, #0e2a47); font: 500 14px 'Poppins', sans-serif; text-decoration: none; }
    .sp-chips a:hover { border-color: var(--sp-cyan, #02b3e4); }
    .sp-chips a.is-active { background: var(--sp-navy, #0e2a47); border-color: var(--sp-navy, #0e2a47); color: #fff; }
    @media (max-width: 640px) { .px-card { flex-direction: column; align-items: flex-start; } .px-card__side { flex-wrap: wrap; } }
</style>
@endsection
