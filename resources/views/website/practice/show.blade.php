@extends('layouts.register')
@section('title', $exam->title . ' - Practice exam')
@section('content')
{{-- A practice exam's start page: rules, marks, the student's attempts. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
@php($PE = \App\Support\PracticeExams::class)

@include('website.partials.page_banner', ['title' => $exam->title, 'crumbs' => [['Practice exams', route('practice.index')]], 'crumbTitle' => 'Start'])

<section class="sp-section sp-soft">
    <div class="container px-wrap">
        @if (session('error'))<div class="px-alert" role="alert">{{ session('error') }}</div>@endif

        <article class="px-start">
            <p class="px-where">{{ $exam->subject_name ?: 'General' }}@if ($exam->chapter_name) · {{ $exam->chapter_name }}@endif</p>
            <h1>{{ $exam->title }}</h1>
            <dl class="px-facts">
                <div><dt>Questions</dt><dd>{{ $totals['questions'] }}</dd></div>
                <div><dt>Time</dt><dd>{{ $exam->duration_minutes }} min</dd></div>
                <div><dt>Total marks</dt><dd>{{ $PE::num($totals['total']) }}</dd></div>
                @if ($exam->pass_percent)<div><dt>Pass mark</dt><dd>{{ $exam->pass_percent }}%</dd></div>@endif
            </dl>
            <ul class="px-rules">
                @if ($totals['sba'])<li><strong>SBA</strong> ({{ $totals['sba'] }}): choose the one best answer. Correct +{{ $PE::num($exam->sba_mark) }}@if ((float) $exam->sba_negative > 0), wrong −{{ $PE::num($exam->sba_negative) }}@endif.</li>@endif
                @if ($totals['mcq'])<li><strong>MCQ</strong> ({{ $totals['mcq'] }}): mark each option True or False. Each right +{{ $PE::num($exam->mcq_mark) }}@if ((float) $exam->mcq_negative > 0), each wrong −{{ $PE::num($exam->mcq_negative) }}@endif.</li>@endif
                <li>Anything left blank scores 0{{ (float) $exam->sba_negative > 0 || (float) $exam->mcq_negative > 0 ? ': if you are not sure, you can leave it' : '' }}.</li>
                <li>Your answers are saved as you go. When the time is up, the exam is submitted by itself.</li>
            </ul>
            @if ($exam->description)<p class="px-desc">{!! nl2br(e($exam->description)) !!}</p>@endif

            <div class="px-actions">
                @if ($running && !$PE::expired($running))
                    <a href="{{ route('practice.attempt', $running->id) }}" class="common-btn-design sp-btn">Continue your attempt ({{ gmdate($PE::secondsLeft($running) >= 3600 ? 'G:i:s' : 'i:s', $PE::secondsLeft($running)) }} left)</a>
                @elseif ($why)
                    <p class="px-why">{{ $why }}</p>
                @else
                    <form method="post" action="{{ route('practice.start', $exam->id) }}" onsubmit="this.querySelector('button').disabled = true">
                        @csrf<button type="submit" class="common-btn-design sp-btn">{{ $attempts->where('status', 'submitted')->count() ? 'Take it again' : 'Start the exam' }}</button>
                    </form>
                @endif
                <a href="{{ route('practice.index') }}" class="sp-btn-ghost">All practice exams</a>
            </div>
        </article>

        @php($done = $attempts->where('status', 'submitted'))
        @if ($done->count())
            <h2 class="px-h">Your attempts</h2>
            <div class="px-table">
                <table>
                    <thead><tr><th>#</th><th>Score</th><th>%</th><th>Time</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($done as $i => $t)
                        <tr>
                            <td>{{ $done->count() - $loop->index }}</td>
                            <td><strong>{{ $PE::num($t->score) }}</strong> / {{ $PE::num($t->total_marks) }}</td>
                            <td>{{ $PE::num($t->percentage) }}%@if ($t->passed !== null) <span class="{{ $t->passed ? 'px-pass' : 'px-fail' }}">{{ $t->passed ? 'Passed' : 'Not passed' }}</span>@endif</td>
                            <td>{{ $PE::durationText($t) }}</td>
                            <td>{{ \Carbon\Carbon::parse($t->submitted_at)->format('j M Y, g:i A') }}</td>
                            <td><a href="{{ route('practice.result', $t->id) }}">Result</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

<style>
    .px-wrap { max-width: 860px; }
    .px-start { background: #fff; border: 1px solid #e4e7ec; border-radius: 18px; padding: 26px 28px; }
    .px-where { margin: 0; color: #0378a6; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: .03em; }
    .px-start h1 { font-size: 26px; margin: 4px 0 18px; color: #101828; }
    .px-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 12px; margin: 0 0 18px; }
    .px-facts div { background: #f5f8fb; border-radius: 12px; padding: 12px 14px; }
    .px-facts dt { font-size: 12px; color: #667085; text-transform: uppercase; letter-spacing: .04em; font-weight: 500; }
    .px-facts dd { margin: 2px 0 0; font-size: 22px; font-weight: 700; color: #0e2a47; }
    .px-rules { padding-left: 20px; color: #344054; line-height: 1.7; }
    .px-desc { background: #fffaeb; border: 1px solid #fedf89; border-radius: 10px; padding: 12px 14px; color: #93370d; }
    .px-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 20px; }
    .px-why { margin: 0; color: #b42318; font-weight: 500; }
    .px-h { font-size: 19px; font-weight: 700; margin: 30px 0 12px; }
    .px-table { background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; overflow-x: auto; }
    .px-table table { width: 100%; border-collapse: collapse; font-size: 15px; }
    .px-table th, .px-table td { padding: 10px 14px; border-bottom: 1px solid #f2f4f7; text-align: left; white-space: nowrap; }
    .px-table th { font-size: 12px; text-transform: uppercase; color: #667085; letter-spacing: .04em; }
    .px-pass { color: #067647; font-weight: 600; margin-left: 4px; }
    .px-fail { color: #b42318; font-weight: 600; margin-left: 4px; }
    .px-alert { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; }
</style>
@endsection
