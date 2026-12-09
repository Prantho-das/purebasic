{{-- Score cell: points of marks, then right / wrong / skipped. Expects $r (point, right_answers, wrong_answers, unanswered_questions) and $marks. --}}
@php($fmt = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); })
<span class="ad-cell-main tabular">{{ $fmt($r->point) }}</span><span class="ad-cell-sub tabular"> / {{ $fmt($marks) }}</span>
<div class="ad-cell-sub tabular" title="Right · wrong · skipped">{{ (int) $r->right_answers }} ✓ · {{ (int) $r->wrong_answers }} ✗ · {{ (int) $r->unanswered_questions }} –</div>
