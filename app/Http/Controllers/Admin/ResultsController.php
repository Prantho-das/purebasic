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
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $exam = ctype_digit((string) $request->query('exam')) ? (int) $request->query('exam') : null;
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        $results = DB::table('modeltest_answers as a')
            ->leftJoin('modeltests as m', 'm.id', '=', 'a.modeltest_id')   // results of deleted exams stay listed
            ->leftJoin('students as st', 'st.id', '=', 'a.student_id')
            ->where('a.status', 1)
            ->when($q !== '', function ($w) use ($q) {
                $w->whereIn('a.student_id', EnrolmentFilters::matchingStudents($q));
            })
            ->when($exam, function ($w) use ($exam) {
                $w->where('a.modeltest_id', $exam);
            })
            ->when($from, function ($w) use ($from) {
                $w->where('a.created_at', '>=', $from . ' 00:00:00');
            })
            ->when($to, function ($w) use ($to) {
                $w->where('a.created_at', '<=', $to . ' 23:59:59');
            })
            ->select('a.id', 'a.student_id', 'a.modeltest_id', 'a.point', 'a.percentage', 'a.right_answers', 'a.wrong_answers',
                'a.unanswered_questions', 'a.total_questions', 'a.created_at',
                'm.name as exam_name', 'm.exam_in_minutes as marks', 'st.name as student_name', 'st.student_id as student_code')
            ->orderBy('a.id', 'desc')
            ->paginate(50);
        $results->appends(array_filter(['q' => $q, 'exam' => $exam, 'from' => $from, 'to' => $to]));

        $examName = $exam ? DB::table('modeltests')->where('id', $exam)->value('name') : null;

        return view('admin.result.all', compact('results', 'q', 'exam', 'from', 'to', 'examName'));
    }

    /** One exam: summary and ranked list (highest score first; ties share the order they were taken in). */
    public function exam($id)
    {
        $m = DB::table('modeltests')->where('id', $id)->first();
        abort_if(!$m, 404);

        $base = DB::table('modeltest_answers as a')->where('a.modeltest_id', $id)->where('a.status', 1);
        $summary = (clone $base)->selectRaw('count(*) as n, avg(a.point) as avg_point, max(a.point) as max_point, count(distinct a.student_id) as students')->first();

        $rows = $base->leftJoin('students as st', 'st.id', '=', 'a.student_id')
            ->select('a.id', 'a.student_id', 'a.point', 'a.percentage', 'a.right_answers', 'a.wrong_answers', 'a.unanswered_questions',
                'a.created_at', 'st.name as student_name', 'st.student_id as student_code', 'st.mobile')
            ->orderBy('a.point', 'desc')->orderBy('a.id')
            ->paginate(100);

        $batches = DB::table('modeltest_batches as mb')->join('memberships as ms', 'ms.id', '=', 'mb.membershipe_id')
            ->where('mb.modeltest_id', $id)->pluck('ms.plan');

        return view('admin.result.point_list', compact('m', 'summary', 'rows', 'batches'));
    }

    private function date($v)
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
