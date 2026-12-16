{{--
    Exam history totals. Needs $examSummary from Modeltest_answer::summaryFor().
--}}
<div class="eh-summary">
    <div class="eh-stat">
        <span class="eh-stat-icon eh-ic-blue"><i class="fa-regular fa-file-check"></i></span>
        <div><span class="eh-stat-value">{{ number_format($examSummary['count']) }}</span><span class="eh-stat-label">Exams taken</span></div>
    </div>
    <div class="eh-stat">
        <span class="eh-stat-icon eh-ic-amber"><i class="fa-regular fa-gauge-high"></i></span>
        <div><span class="eh-stat-value">{{ $examSummary['avg'] !== null ? $examSummary['avg'] . '%' : '–' }}</span><span class="eh-stat-label">Average score</span></div>
    </div>
    <div class="eh-stat">
        <span class="eh-stat-icon eh-ic-green"><i class="fa-regular fa-trophy"></i></span>
        <div><span class="eh-stat-value">{{ $examSummary['best'] !== null ? $examSummary['best'] . '%' : '–' }}</span><span class="eh-stat-label">Best score</span></div>
    </div>
    @if ($examSummary['graded'])
        <div class="eh-stat">
            <span class="eh-stat-icon eh-ic-violet"><i class="fa-regular fa-circle-check"></i></span>
            <div><span class="eh-stat-value">{{ $examSummary['passed'] }}<small> of {{ $examSummary['graded'] }}</small></span><span class="eh-stat-label">Passed</span></div>
        </div>
    @endif
</div>
