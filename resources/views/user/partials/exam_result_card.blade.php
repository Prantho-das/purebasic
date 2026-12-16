{{--
    One exam result card (exam history page and the profile Exam History tab).
    Needs $data: a Modeltest_answer with ->modeltest loaded.
--}}
@php
    $num = function ($n) { return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'); };
@endphp
@php
    $modeltest = $data->modeltest;
    // Saved as both "Regular exam" and "Regular Exam"
    $isRegular = strcasecmp(trim((string) $modeltest->exam_pattern), 'Regular exam') === 0;
    $total = (float) $modeltest->exam_in_minutes; // total marks are kept in this column
    $pct = $data->percentage !== null
        ? (float) $data->percentage
        : ($total > 0 ? round((float) $data->point / $total * 100, 1) : null);
    $pctClass = $pct === null ? '' : ($pct >= 70 ? 'good' : ($pct >= 40 ? 'warning' : 'critical'));
    $hasSolveClass = $modeltest->solve_shet && $modeltest->solve_shet !== 'null';
@endphp

<div class="enrolled-course-item eh-item">
    <div class="d-flex justify-content-between align-items-start" style="gap:8px">
        <p class="course-title">{{ $modeltest->name }}</p>
        @if ($data->pass_status === 'Passed')
            <span class="profile-status-badge badge-active" style="flex-shrink:0"><span class="dot"></span> Passed</span>
        @elseif ($data->pass_status === 'Failed')
            <span class="profile-status-badge badge-inactive" style="flex-shrink:0"><span class="dot"></span> Failed</span>
        @endif
    </div>
    <p class="course-graduation">
        {{ trim((string) $modeltest->exam_pattern) ?: 'Exam' }}
        @if ($data->created_at) · {{ \Carbon\Carbon::parse($data->created_at)->format('d M Y') }}@endif
    </p>

    <div class="eh-marks">
        <div>
            <span class="eh-label">{{ $isRegular ? 'FCPS standard' : 'Obtained marks' }}</span>
            <span class="eh-value">{{ $num($data->point) }}@if ($total > 0)<small> / {{ $num($total) }}</small>@endif</span>
        </div>
        @if ($isRegular && $data->point_1 !== null && $total > 0)
            <div>
                <span class="eh-label">MS/MD/DDS standard</span>
                <span class="eh-value">{{ $num($data->point_1) }}<small> / {{ $num($total / 2) }}</small></span>
            </div>
        @endif
        @if ($pct !== null)
            <div>
                <span class="eh-label">Score</span>
                <span class="eh-value days-remaining {{ $pctClass }}">{{ $num($pct) }}%</span>
            </div>
        @endif
    </div>

    <div class="course-actions">
        <a href="{{ url('/seeAnswerResult/' . $data->id) }}" class="course-action-btn btn-lecture"><i class="fa-regular fa-file-lines"></i> Solve sheet</a>
        @if ($isRegular)
            <a href="{{ url('/exam/point/list/fcps/' . $data->modeltest_id) }}" class="course-action-btn btn-exam"><i class="fa-regular fa-trophy"></i> FCPS merit list</a>
            <a href="{{ url('/exam/point/list/ms_md_dds/' . $data->modeltest_id) }}" class="course-action-btn btn-exam"><i class="fa-regular fa-trophy"></i> MS/MD/DDS merit list</a>
            <a href="{{ url('/exam/point/list/discipline/' . $data->modeltest_id) }}" class="course-action-btn btn-schedule"><i class="fa-regular fa-list-ol"></i> Discipline-wise</a>
        @else
            <a href="{{ url('/exam/point/list/' . $data->modeltest_id) }}" class="course-action-btn btn-exam"><i class="fa-regular fa-trophy"></i> Merit list</a>
        @endif
        @if ($hasSolveClass)
            <a href="{{ url('/solve_class/' . $data->modeltest_id) }}" class="course-action-btn btn-live"><i class="fa-regular fa-circle-play"></i> Solve class</a>
        @endif
    </div>
</div>
