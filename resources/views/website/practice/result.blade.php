@extends('layouts.register')
@section('title', $exam->title . ' - Result')
@section('content')
{{-- A finished practice attempt: score, breakdown and (when the exam allows it) every question with the right answers. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('assets/css/question-text.css') }}?v=1">
@php
    $PE = \App\Support\PracticeExams::class;
    $letters = range('A', 'Z');
    $pct = (float) $a->percentage;
    $tone = $a->passed === null ? ($pct >= 60 ? 'good' : ($pct >= 40 ? 'mid' : 'low')) : ($a->passed ? 'good' : 'low');
@endphp

@include('website.partials.page_banner', ['title' => $exam->title, 'crumbs' => [['Practice exams', route('practice.index')], [$exam->title, route('practice.show', $exam->id)]], 'crumbTitle' => 'Result'])

<section class="sp-section sp-soft">
    <div class="container pr-wrap">
        <article class="pr-score pr-score--{{ $tone }}">
            <div class="pr-score__main">
                <p class="pr-label">Your score</p>
                <p class="pr-big"><strong>{{ $PE::num($a->score) }}</strong> <span>/ {{ $PE::num($a->total_marks) }}</span></p>
                <p class="pr-pct">{{ $PE::num($pct) }}%
                    @if ($a->passed !== null)
                        <span class="pr-badge {{ $a->passed ? 'is-pass' : 'is-fail' }}">{{ $a->passed ? 'Passed' : 'Not passed' }} (pass mark {{ $exam->pass_percent }}%)</span>
                    @endif
                </p>
                @if ($a->timed_out)<p class="pr-note">The time ran out, so the exam was submitted with the answers saved by then.</p>@endif
            </div>
            <dl class="pr-facts">
                <div><dt>Time taken</dt><dd>{{ $PE::durationText($a) ?: '—' }}</dd></div>
                <div><dt>Best score</dt><dd>{{ $best !== null ? $PE::num($best) . '%' : '—' }}</dd></div>
                <div><dt>Attempts</dt><dd>{{ $count }}</dd></div>
            </dl>
        </article>

        <div class="pr-break">
            @if ($a->sba_right + $a->sba_wrong > 0 || $questions->where('is_multi', 0)->count())
                <div class="pr-break__card">
                    <h2>SBA</h2>
                    <p><span class="pr-ok">{{ $a->sba_right }} right</span> · <span class="pr-bad">{{ $a->sba_wrong }} wrong</span></p>
                    <p class="pr-sub">+{{ $PE::num($exam->sba_mark) }} each right{{ (float) $exam->sba_negative > 0 ? ', −' . $PE::num($exam->sba_negative) . ' each wrong' : '' }}</p>
                </div>
            @endif
            @if ($questions->where('is_multi', 1)->count())
                <div class="pr-break__card">
                    <h2>MCQ options</h2>
                    <p><span class="pr-ok">{{ $a->mcq_right }} right</span> · <span class="pr-bad">{{ $a->mcq_wrong }} wrong</span></p>
                    <p class="pr-sub">+{{ $PE::num($exam->mcq_mark) }} each right{{ (float) $exam->mcq_negative > 0 ? ', −' . $PE::num($exam->mcq_negative) . ' each wrong' : '' }}</p>
                </div>
            @endif
            <div class="pr-break__card">
                <h2>Left blank</h2>
                <p>{{ $a->unanswered }} question{{ $a->unanswered == 1 ? '' : 's' }}</p>
                <p class="pr-sub">Blank answers score 0</p>
            </div>
        </div>

        <div class="pr-actions">
            @if ($canRetake)
                <form method="post" action="{{ route('practice.start', $exam->id) }}" onsubmit="this.querySelector('button').disabled = true">
                    @csrf<button type="submit" class="common-btn-design sp-btn">Take it again</button>
                </form>
            @endif
            <a href="{{ route('practice.show', $exam->id) }}" class="sp-btn-ghost">All my attempts</a>
            <a href="{{ route('practice.index') }}" class="sp-btn-ghost">Practice exams</a>
        </div>

        @if ($exam->show_answers)
            <h2 class="pr-h">Answers</h2>
            <p class="pr-key"><span class="pr-chip is-right">Correct answer</span> <span class="pr-chip is-wrong">Your wrong answer</span></p>
            @foreach ($questions as $i => $q)
                @php
                    $ans = $answers[(string) $q->id] ?? null;
                    $m = (float) ($marks[$q->id] ?? 0);
                    $blank = $ans === null || (is_array($ans) && !$ans);
                @endphp
                <section class="pr-q">
                    <div class="pr-q__head">
                        <span class="pr-q__n">{{ $i + 1 }}</span>
                        <span class="pr-q__type">{{ (int) $q->is_multi === 1 ? 'MCQ' : 'SBA' }}</span>
                        <span class="pr-q__mark {{ $blank ? 'is-blank' : ($m > 0 ? 'is-plus' : ($m < 0 ? 'is-minus' : 'is-zero')) }}">
                            {{ $blank ? 'Not answered · 0' : ($m > 0 ? '+' : ($m < 0 ? '−' : '')) . $PE::num(abs($m)) }}
                        </span>
                    </div>
                    <div class="pr-q__text q-rich">{!! \App\Support\RichText::question($q->question) !!}</div>

                    @if ((int) $q->is_multi === 1)
                        <table class="pr-mcq">
                            <thead><tr><th></th><th>Option</th><th>Answer</th><th>Yours</th></tr></thead>
                            <tbody>
                            @foreach ($q->options as $k => $o)
                                @php
                                    $truth = (int) (bool) $o->correct_or_not;
                                    $mine = is_array($ans) && array_key_exists((string) $o->id, $ans) ? (int) $ans[(string) $o->id] : null;
                                @endphp
                                <tr class="{{ $mine === null ? '' : ($mine === $truth ? 'is-right' : 'is-wrong') }}">
                                    <td><span class="pr-letter">{{ $letters[$k] ?? $k + 1 }}</span></td>
                                    <td>@include('website.practice._option', ['text' => $o->option])</td>
                                    <td><strong class="{{ $truth ? 'pr-ok' : 'pr-bad' }}">{{ $truth ? 'True' : 'False' }}</strong></td>
                                    <td>{{ $mine === null ? '—' : ($mine ? 'True' : 'False') }}@if ($mine !== null) <span class="sr-only">{{ $mine === $truth ? '(right)' : '(wrong)' }}</span>@endif</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @else
                        <ul class="pr-sba">
                            @foreach ($q->options as $k => $o)
                                @php
                                    $isRight = (int) $o->correct_or_not === 1;
                                    $picked = !is_array($ans) && $ans !== null && (int) $ans === (int) $o->id;
                                @endphp
                                <li class="{{ $isRight ? 'is-right' : ($picked ? 'is-wrong' : '') }}">
                                    <span class="pr-letter">{{ $letters[$k] ?? $k + 1 }}</span>
                                    <span class="pr-opt">@include('website.practice._option', ['text' => $o->option])</span>
                                    @if ($picked)<span class="pr-yours">Your answer</span>@endif
                                    @if ($isRight)<span class="sr-only">(correct answer)</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if (trim(strip_tags((string) $q->detailss)) !== '' || $q->solve_link)
                        <details class="pr-explain">
                            <summary>Explanation</summary>
                            @if (trim(strip_tags((string) $q->detailss)) !== '')<div class="q-rich">{!! \App\Support\RichText::question($q->detailss) !!}</div>@endif
                            @if ($q->solve_link)<p><a href="{{ $q->solve_link }}" target="_blank" rel="noopener">Watch the solution</a></p>@endif
                        </details>
                    @endif
                </section>
            @endforeach
        @else
            <p class="pr-hidden">The answers for this exam are not shown.</p>
        @endif
    </div>
</section>

<style>
    .pr-wrap { max-width: 900px; }
    .pr-score { display: flex; flex-wrap: wrap; gap: 20px; align-items: center; justify-content: space-between; background: #fff; border: 1px solid #e4e7ec; border-left: 6px solid #0378a6; border-radius: 18px; padding: 22px 26px; }
    .pr-score--good { border-left-color: #12b76a; }
    .pr-score--mid { border-left-color: #f79009; }
    .pr-score--low { border-left-color: #f04438; }
    .pr-label { margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: #667085; font-weight: 600; }
    .pr-big { margin: 2px 0; font-size: 20px; color: #475467; }
    .pr-big strong { font-size: 44px; color: #0e2a47; line-height: 1.1; }
    .pr-pct { margin: 0; font-size: 18px; font-weight: 700; color: #0e2a47; display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
    .pr-badge { font-size: 13px; font-weight: 600; padding: 3px 10px; border-radius: 999px; }
    .pr-badge.is-pass { background: #ecfdf3; color: #067647; }
    .pr-badge.is-fail { background: #fef3f2; color: #b42318; }
    .pr-note { margin: 10px 0 0; font-size: 14px; color: #b54708; }
    .pr-facts { display: flex; gap: 12px; margin: 0; flex-wrap: wrap; }
    .pr-facts div { background: #f5f8fb; border-radius: 12px; padding: 10px 14px; min-width: 110px; }
    .pr-facts dt { font-size: 12px; color: #667085; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
    .pr-facts dd { margin: 2px 0 0; font-size: 18px; font-weight: 700; color: #0e2a47; }
    .pr-break { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-top: 14px; }
    .pr-break__card { background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; padding: 14px 16px; }
    .pr-break__card h2 { font-size: 14px; font-weight: 700; color: #344054; margin: 0 0 4px; }
    .pr-break__card p { margin: 0; }
    .pr-sub { font-size: 13px; color: #667085; margin-top: 4px !important; }
    .pr-ok { color: #067647; font-weight: 600; }
    .pr-bad { color: #b42318; font-weight: 600; }
    .pr-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin: 20px 0 8px; }
    .pr-h { font-size: 22px; margin: 26px 0 6px; color: #101828; }
    .pr-key { display: flex; gap: 8px; margin-bottom: 14px; }
    .pr-chip { font-size: 12px; padding: 3px 10px; border-radius: 999px; font-weight: 600; }
    .pr-chip.is-right { background: #ecfdf3; color: #067647; border: 1px solid #abefc6; }
    .pr-chip.is-wrong { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
    .pr-q { background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; padding: 16px 20px; margin-bottom: 12px; }
    .pr-q__head { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
    .pr-q__n { width: 28px; height: 28px; border-radius: 8px; background: #0e2a47; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 13px; }
    .pr-q__type { flex: 1; font-size: 12px; font-weight: 600; color: #0378a6; letter-spacing: .03em; }
    .pr-q__mark { font-weight: 700; font-size: 14px; padding: 3px 10px; border-radius: 999px; }
    .pr-q__mark.is-plus { background: #ecfdf3; color: #067647; }
    .pr-q__mark.is-minus { background: #fef3f2; color: #b42318; }
    .pr-q__mark.is-zero, .pr-q__mark.is-blank { background: #f2f4f7; color: #475467; }
    .pr-q__text { font-size: 16px; color: #101828; margin-bottom: 10px; }
    .pr-letter { width: 24px; height: 24px; border-radius: 50%; border: 1px solid #d0d5dd; display: inline-grid; place-items: center; font-size: 12px; font-weight: 600; color: #475467; flex: none; }
    .pr-sba { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
    .pr-sba li { display: flex; align-items: flex-start; gap: 10px; padding: 8px 12px; border: 1px solid #e4e7ec; border-radius: 10px; }
    .pr-sba li.is-right { background: #ecfdf3; border-color: #75e0a7; }
    .pr-sba li.is-right .pr-letter { background: #12b76a; border-color: #12b76a; color: #fff; }
    .pr-sba li.is-wrong { background: #fef3f2; border-color: #fda29b; }
    .pr-sba li.is-wrong .pr-letter { background: #f04438; border-color: #f04438; color: #fff; }
    .pr-opt { flex: 1; min-width: 0; }
    .pr-yours { font-size: 12px; font-weight: 600; color: #475467; background: #fff; border: 1px solid #d0d5dd; border-radius: 999px; padding: 1px 8px; flex: none; }
    .pr-mcq { width: 100%; border-collapse: separate; border-spacing: 0 6px; }
    .pr-mcq th { font-size: 12px; color: #667085; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; padding: 0 10px; }
    .pr-mcq td { padding: 8px 10px; border-top: 1px solid #e4e7ec; border-bottom: 1px solid #e4e7ec; vertical-align: top; }
    .pr-mcq td:first-child { border-left: 1px solid #e4e7ec; border-radius: 10px 0 0 10px; width: 40px; }
    .pr-mcq td:last-child { border-right: 1px solid #e4e7ec; border-radius: 0 10px 10px 0; white-space: nowrap; font-weight: 600; }
    .pr-mcq td:nth-child(3) { white-space: nowrap; }
    .pr-mcq tr.is-right td { background: #ecfdf3; }
    .pr-mcq tr.is-wrong td { background: #fef3f2; }
    .pr-explain { margin-top: 10px; background: #f5f8fb; border-radius: 10px; padding: 10px 14px; }
    .pr-explain summary { cursor: pointer; font-weight: 600; color: #0378a6; }
    .pr-explain .q-rich { margin-top: 8px; }
    .pr-hidden { color: #667085; margin-top: 18px; }
    @media (max-width: 575.98px) {
        .pr-score { padding: 18px; }
        .pr-big strong { font-size: 36px; }
        .pr-q { padding: 14px; }
    }
</style>
@endsection
