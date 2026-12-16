{{--
    One exam result row (exam history page and the profile Exam History tab).
    Needs $data: a Modeltest_answer with ->modeltest loaded. Styles: user.partials.exam_result_styles.
--}}
@php
    $num = function ($n) { return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'); };
    $modeltest = $data->modeltest;
    // Saved as both "Regular exam" and "Regular Exam"
    $isRegular = strcasecmp(trim((string) $modeltest->exam_pattern), 'Regular exam') === 0;
    $total = (float) $modeltest->exam_in_minutes; // total marks are kept in this column
    $pct = $data->scorePercent();
    $tone = $pct === null ? 'none' : ($pct >= 70 ? 'good' : ($pct >= 40 ? 'mid' : 'low'));
    $hasSolveClass = $modeltest->solve_shet && $modeltest->solve_shet !== 'null';
@endphp
<article class="eh-row">
    <div class="eh-score eh-tone-{{ $tone }}" aria-label="Score {{ $pct !== null ? $num($pct) . '%' : 'not available' }}">
        <span class="eh-score-num">{{ $pct !== null ? $num(round($pct)) : '–' }}<small>{{ $pct !== null ? '%' : '' }}</small></span>
        <span class="eh-score-bar"><span style="width: {{ $pct !== null ? max(0, min(100, $pct)) : 0 }}%"></span></span>
    </div>

    <div class="eh-main">
        <div class="eh-name-line">
            <h3 class="eh-name">{{ $modeltest->name }}</h3>
            @if ($data->pass_status === 'Passed')
                <span class="profile-status-badge badge-active"><span class="dot"></span> Passed</span>
            @elseif ($data->pass_status === 'Failed')
                <span class="profile-status-badge badge-inactive"><span class="dot"></span> Failed</span>
            @endif
        </div>
        <p class="eh-meta">
            <span>{{ trim((string) $modeltest->exam_pattern) ?: 'Exam' }}</span>
            @if ($data->created_at)<span><i class="fa-regular fa-calendar"></i> {{ \Carbon\Carbon::parse($data->created_at)->format('d M Y') }}</span>@endif
            @if ($data->total_questions)<span><i class="fa-regular fa-list-check"></i> {{ $data->total_questions }} {{ \Illuminate\Support\Str::plural('question', $data->total_questions) }}</span>@endif
        </p>
        <dl class="eh-marks">
            <div>
                <dt>{{ $isRegular ? 'FCPS' : 'Marks' }}</dt>
                <dd>{{ $num($data->point) }}@if ($total > 0) <small>/ {{ $num($total) }}</small>@endif</dd>
            </div>
            @if ($isRegular && $data->point_1 !== null && $total > 0)
                <div>
                    <dt>MS/MD/DDS</dt>
                    <dd>{{ $num($data->point_1) }} <small>/ {{ $num($total / 2) }}</small></dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="eh-actions">
        <a href="{{ url('/seeAnswerResult/' . $data->id) }}" class="eh-btn eh-btn-primary"><i class="fa-regular fa-file-lines"></i> Solve sheet</a>
        @if ($isRegular)
            <details class="eh-menu">
                <summary class="eh-btn"><i class="fa-regular fa-trophy"></i> Merit lists <i class="fa-regular fa-chevron-down eh-caret"></i></summary>
                <div class="eh-menu-list">
                    <a href="{{ url('/exam/point/list/fcps/' . $data->modeltest_id) }}">FCPS merit list</a>
                    <a href="{{ url('/exam/point/list/ms_md_dds/' . $data->modeltest_id) }}">MS/MD/DDS merit list</a>
                    <a href="{{ url('/exam/point/list/discipline/' . $data->modeltest_id) }}">Discipline-wise merit list</a>
                </div>
            </details>
        @else
            <a href="{{ url('/exam/point/list/' . $data->modeltest_id) }}" class="eh-btn"><i class="fa-regular fa-trophy"></i> Merit list</a>
        @endif
        @if ($hasSolveClass)
            <a href="{{ url('/solve_class/' . $data->modeltest_id) }}" class="eh-btn"><i class="fa-regular fa-circle-play"></i> Solve class</a>
        @endif
    </div>
</article>
