<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\EnrolmentFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Exam results (modeltest_answers). Read-only.
 * "Marks" is modeltests.exam_in_minutes: the column is misnamed, the old screens showed it as total marks.
 */
class ResultsController extends Controller
{
    /** How results can be grouped: key => [label, SQL key, SQL label]. */
    const GROUPS = [
        'exam'       => 'Exam',
        'discipline' => 'Discipline',
        'candidate'  => 'Candidate type',
        'pattern'    => 'Exam type',
        'batch'      => 'Batch',
    ];

    public function index(Request $request)
    {
        $f = $this->filters($request);
        $view = $request->query('view') === 'grouped' ? 'grouped' : 'attempts';
        $by = isset(self::GROUPS[$request->query('by')]) ? $request->query('by') : 'exam';

        $base = $this->filtered($f);
        $options = $this->options();
        $examName = $f['exam'] ? DB::table('modeltests')->where('id', $f['exam'])->value('name') : null;
        $batchName = $f['batch'] ? DB::table('memberships')->where('id', $f['batch'])->value('plan') : null;
        $groupLabels = self::GROUPS;

        if ($view === 'grouped') {
            $groups = $this->grouped($base, $by)->paginate(50);
            $groups->appends(array_filter($f + ['view' => 'grouped', 'by' => $by]));
            $total = (clone $base)->count();
            return view('admin.result.all', compact('f', 'view', 'by', 'groups', 'total', 'options', 'examName', 'batchName', 'groupLabels'));
        }

        $results = $base
            ->select('a.id', 'a.student_id', 'a.modeltest_id', 'a.point', 'a.point_1', 'a.percentage', 'a.right_answers', 'a.wrong_answers',
                'a.unanswered_questions', 'a.total_questions', 'a.created_at', 'a.discipline', 'a.candidate_type', 'a.pass_status',
                'm.name as exam_name', 'm.exam_in_minutes as marks', 'st.name as student_name', 'st.student_id as student_code')
            ->orderBy('a.id', 'desc')
            ->paginate(50);
        $results->appends(array_filter($f));

        return view('admin.result.all', compact('f', 'view', 'by', 'results', 'options', 'examName', 'batchName', 'groupLabels'));
    }

    private function filters(Request $request)
    {
        $id = function ($v) { return ctype_digit((string) $v) ? (int) $v : null; };
        $text = function ($v) { $v = trim((string) $v); return $v === '' ? null : mb_substr($v, 0, 100); };
        return [
            'q'          => trim((string) $request->query('q', '')),
            'exam'       => $id($request->query('exam')),
            'batch'      => $id($request->query('batch')),
            'discipline' => $text($request->query('discipline')),
            'candidate'  => $text($request->query('candidate')),
            'pattern'    => $text($request->query('pattern')),
            'from'       => $this->date($request->query('from')),
            'to'         => $this->date($request->query('to')),
        ];
    }

    /** Attempts matching the filters ("none" picks attempts where the field is empty). */
    private function filtered(array $f)
    {
        $field = function ($q, $col, $v) {
            $v === 'none' ? $q->where(function ($w) use ($col) { $w->whereNull($col)->orWhere($col, ''); }) : $q->where($col, $v);
        };
        return DB::table('modeltest_answers as a')
            ->leftJoin('modeltests as m', 'm.id', '=', 'a.modeltest_id')   // results of deleted exams stay listed
            ->leftJoin('students as st', 'st.id', '=', 'a.student_id')
            ->where('a.status', 1)
            ->when($f['q'] !== '', function ($w) use ($f) {
                $w->whereIn('a.student_id', EnrolmentFilters::matchingStudents($f['q']));
            })
            ->when($f['exam'], function ($w) use ($f) { $w->where('a.modeltest_id', $f['exam']); })
            ->when($f['batch'], function ($w) use ($f) {
                $w->whereIn('a.modeltest_id', DB::table('modeltest_batches')->where('membershipe_id', $f['batch'])->select('modeltest_id'));
            })
            ->when($f['discipline'], function ($w) use ($f, $field) { $field($w, 'a.discipline', $f['discipline']); })
            ->when($f['candidate'], function ($w) use ($f, $field) { $field($w, 'a.candidate_type', $f['candidate']); })
            ->when($f['pattern'], function ($w) use ($f, $field) { $field($w, 'a.exam_pattern', $f['pattern']); })
            ->when($f['from'], function ($w) use ($f) { $w->where('a.created_at', '>=', $f['from'] . ' 00:00:00'); })
            ->when($f['to'], function ($w) use ($f) { $w->where('a.created_at', '<=', $f['to'] . ' 23:59:59'); });
    }

    /**
     * One row per group with attempts, students, average and best score (as % of the exam's marks,
     * so groups that mix exams compare fairly) and pass/fail counts where the exam records them.
     * By batch, an attempt counts in every batch its exam is offered to.
     */
    private function grouped($base, $by)
    {
        $pct = 'CASE WHEN m.exam_in_minutes > 0 THEN a.point * 100 / m.exam_in_minutes END';
        $q = clone $base;
        switch ($by) {
            case 'discipline':
                $q->selectRaw("COALESCE(NULLIF(a.discipline, ''), 'none') as gkey, MAX(COALESCE(NULLIF(a.discipline, ''), 'Not given')) as glabel");
                break;
            case 'candidate':
                $q->selectRaw("COALESCE(NULLIF(a.candidate_type, ''), 'none') as gkey, MAX(COALESCE(NULLIF(a.candidate_type, ''), 'Not given')) as glabel");
                break;
            case 'pattern':
                $q->selectRaw("COALESCE(NULLIF(a.exam_pattern, ''), 'none') as gkey, MAX(COALESCE(NULLIF(a.exam_pattern, ''), 'Not given')) as glabel");
                break;
            case 'batch':
                $q->join('modeltest_batches as mb', 'mb.modeltest_id', '=', 'a.modeltest_id')
                    ->leftJoin('memberships as ms', 'ms.id', '=', 'mb.membershipe_id')
                    ->selectRaw("mb.membershipe_id as gkey, COALESCE(MAX(ms.plan), CONCAT('Batch #', mb.membershipe_id)) as glabel");
                break;
            default:
                $q->selectRaw("a.modeltest_id as gkey, COALESCE(MAX(m.name), CONCAT('Deleted exam #', a.modeltest_id)) as glabel, MAX(m.exam_in_minutes) as marks, MAX(a.created_at) as last_taken");
        }
        $q->selectRaw("COUNT(*) as attempts, COUNT(DISTINCT a.student_id) as students, AVG($pct) as avg_pct, MAX($pct) as best_pct,
                AVG(a.point) as avg_point, MAX(a.point) as best_point,
                SUM(a.pass_status = 'Passed') as passed, SUM(a.pass_status = 'Failed') as failed")
            ->groupBy('gkey');
        // Wrapped so the paginator can count the groups.
        return DB::table(DB::raw('(' . $q->toSql() . ') as g'))->mergeBindings($q)
            ->orderBy($by === 'exam' ? 'last_taken' : 'attempts', 'desc')->orderBy('glabel');
    }

    /** Values for the filter menus. */
    private function options()
    {
        $distinct = function ($col) {
            return DB::table('modeltest_answers')->where('status', 1)->whereNotNull($col)->where($col, '<>', '')
                ->distinct()->orderBy($col)->pluck($col);
        };
        return [
            'discipline' => $distinct('discipline'),
            'candidate'  => $distinct('candidate_type'),
            'pattern'    => $distinct('exam_pattern'),
            'batches'    => DB::table('modeltest_batches as mb')->join('memberships as ms', 'ms.id', '=', 'mb.membershipe_id')
                ->distinct()->orderBy('ms.id', 'desc')->get(['ms.id', 'ms.plan']),
        ];
    }

    /**
     * One exam: summary and ranked list (highest score first; ties share the order they were taken in).
     * Group-wise: ?discipline= and ?candidate= rank one group, like the students' "point list by
     * discipline" page (ranked by the discipline mark, point_1, when the exam records it).
     */
    public function exam(Request $request, $id)
    {
        $m = DB::table('modeltests')->where('id', $id)->first();
        abort_if(!$m, 404);

        $all = DB::table('modeltest_answers as a')->where('a.modeltest_id', $id)->where('a.status', 1);
        $disciplines = (clone $all)->whereNotNull('a.discipline')->where('a.discipline', '<>', '')
            ->groupBy('a.discipline')->orderBy('a.discipline')->selectRaw('a.discipline as name, COUNT(*) as n')->get();
        $candidates = (clone $all)->whereNotNull('a.candidate_type')->where('a.candidate_type', '<>', '')
            ->groupBy('a.candidate_type')->orderBy('a.candidate_type')->selectRaw('a.candidate_type as name, COUNT(*) as n')->get();
        $discipline = $disciplines->pluck('name')->contains($request->query('discipline')) ? $request->query('discipline') : null;
        $candidate = $candidates->pluck('name')->contains($request->query('candidate')) ? $request->query('candidate') : null;

        $base = (clone $all)
            ->when($discipline, function ($w) use ($discipline) { $w->where('a.discipline', $discipline); })
            ->when($candidate, function ($w) use ($candidate) { $w->where('a.candidate_type', $candidate); });
        $summary = (clone $base)->selectRaw('count(*) as n, avg(a.point) as avg_point, max(a.point) as max_point, count(distinct a.student_id) as students')->first();
        $hasGroupMark = (clone $all)->whereNotNull('a.point_1')->exists();
        $byGroupMark = $discipline && $hasGroupMark;

        $rows = $base->leftJoin('students as st', 'st.id', '=', 'a.student_id')
            ->select('a.id', 'a.student_id', 'a.point', 'a.point_1', 'a.percentage', 'a.right_answers', 'a.wrong_answers', 'a.unanswered_questions',
                'a.created_at', 'a.discipline', 'a.candidate_type', 'st.name as student_name', 'st.student_id as student_code', 'st.mobile')
            ->when($byGroupMark, function ($q) { $q->orderByRaw('a.point_1 IS NULL')->orderBy('a.point_1', 'desc'); })
            ->orderBy('a.point', 'desc')->orderBy('a.id')
            ->paginate(100);
        $rows->appends(array_filter(['discipline' => $discipline, 'candidate' => $candidate]));

        $batches = DB::table('modeltest_batches as mb')->join('memberships as ms', 'ms.id', '=', 'mb.membershipe_id')
            ->where('mb.modeltest_id', $id)->pluck('ms.plan');

        return view('admin.result.point_list', compact('m', 'summary', 'rows', 'batches', 'disciplines', 'candidates', 'discipline', 'candidate', 'hasGroupMark', 'byGroupMark'));
    }

    private function date($v)
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
