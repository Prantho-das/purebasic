<?php

namespace App\Http\Controllers;

use App\Support\PracticeExams;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Students: the practice exams they may take (/practice-exams), an exam's start page, the timed
 * attempt (answers saved as they go) and the result with the answers. Rules: App\Support\PracticeExams.
 */
class PracticeExamController extends Controller
{
    public function index(Request $request)
    {
        $sid = (int) Session::get('id');
        PracticeExams::finishExpired($sid);
        $exams = PracticeExams::visibleFor($sid);
        $mine = $this->myStats($sid, $exams->pluck('id')->all());
        $subjects = $exams->map(function ($e) { return ['id' => (int) $e->subject_id, 'name' => $e->subject_name ? str_replace('_', ' ', $e->subject_name) : 'General']; })
            ->unique('id')->values();
        $subject = $request->has('subject') ? (int) $request->input('subject') : null;
        if ($subject !== null) {
            $exams = $exams->filter(function ($e) use ($subject) { return (int) $e->subject_id === $subject; })->values();
        }
        $counts = DB::table('practice_questions')->whereIn('practice_exam_id', $exams->pluck('id')->all() ?: [0])
            ->select('practice_exam_id', DB::raw('COUNT(*) n'))->groupBy('practice_exam_id')->pluck('n', 'practice_exam_id');
        return view('website.practice.index', compact('exams', 'mine', 'subjects', 'subject', 'counts'));
    }

    public function show($id)
    {
        $sid = (int) Session::get('id');
        PracticeExams::finishExpired($sid);
        $exam = $this->exam($id);
        $why = PracticeExams::refusal($exam, $sid);
        if ($why && !DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('student_id', $sid)->exists()) {
            abort(404);   // not theirs to see at all
        }
        $exam->subject_name = $exam->subject_id ? str_replace('_', ' ', (string) DB::table('categories')->where('id', $exam->subject_id)->value('name')) : null;
        $exam->chapter_name = $exam->chapter_id ? DB::table('chapters')->where('id', $exam->chapter_id)->value('name') : null;
        $totals = PracticeExams::totals($exam);
        $attempts = DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('student_id', $sid)->orderBy('id', 'desc')->get();
        $running = $attempts->firstWhere('status', 'running');
        return view('website.practice.show', compact('exam', 'why', 'totals', 'attempts', 'running'));
    }

    public function start($id)
    {
        $sid = (int) Session::get('id');
        $exam = $this->exam($id);
        if ($why = PracticeExams::refusal($exam, $sid)) {
            return redirect()->route('practice.index')->with('error', $why);
        }
        $attempt = PracticeExams::start($exam, $sid);
        return redirect()->route('practice.attempt', $attempt->id);
    }

    public function attempt($id)
    {
        $a = $this->mine($id);
        if ($a->status === 'running' && PracticeExams::expired($a)) {
            $a = PracticeExams::finish($a, null);
        }
        if ($a->status !== 'running') {
            return redirect()->route('practice.result', $a->id);
        }
        $exam = $this->exam($a->practice_exam_id);
        $questions = PracticeExams::questionsFor($a);
        $answers = PracticeExams::cleanAnswers($questions, $a->answers);
        $left = PracticeExams::secondsLeft($a);
        $totals = PracticeExams::totals($exam, $questions->pluck('id')->all());
        return response()->view('website.practice.take', compact('a', 'exam', 'questions', 'answers', 'left', 'totals'))
            ->header('Cache-Control', 'no-store');
    }

    /** Answers saved while the student works (JSON). */
    public function save(Request $request, $id)
    {
        $a = $this->mine($id);
        $ok = PracticeExams::save($a, $request->input('answers'));
        if (!$ok) {
            return response()->json(['ok' => false, 'closed' => true, 'result' => route('practice.result', $a->id)], 409);
        }
        return response()->json(['ok' => true, 'left' => PracticeExams::secondsLeft($a)]);
    }

    public function submit(Request $request, $id)
    {
        $a = $this->mine($id);
        $a = PracticeExams::finish($a, $request->has('answers') ? $request->input('answers') : null);
        return redirect()->route('practice.result', $a->id);
    }

    public function result($id)
    {
        $a = $this->mine($id);
        if ($a->status === 'running') {
            if (!PracticeExams::expired($a)) {
                return redirect()->route('practice.attempt', $a->id);
            }
            $a = PracticeExams::finish($a, null);
        }
        $exam = $this->exam($a->practice_exam_id);
        $questions = PracticeExams::questionsFor($a);
        $answers = PracticeExams::cleanAnswers($questions, $a->answers);
        $marks = PracticeExams::grade($exam, $questions, $answers)['per'];
        $best = DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('student_id', $a->student_id)->where('status', 'submitted')->max('percentage');
        $count = DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('student_id', $a->student_id)->where('status', 'submitted')->count();
        $canRetake = PracticeExams::refusal($exam, $a->student_id) === null;
        return view('website.practice.result', compact('a', 'exam', 'questions', 'answers', 'marks', 'best', 'count', 'canRetake'));
    }

    // ----- helpers -----------------------------------------------------------------------------

    /** [exam id => (attempts, best %, last %)] for this student. */
    private function myStats($sid, array $ids)
    {
        if (!$ids) return collect();
        return DB::table('practice_attempts')->where('student_id', $sid)->whereIn('practice_exam_id', $ids)->where('status', 'submitted')
            ->select('practice_exam_id', DB::raw('COUNT(*) AS n'), DB::raw('MAX(percentage) AS best'))
            ->groupBy('practice_exam_id')->get()->keyBy('practice_exam_id');
    }

    private function mine($id)
    {
        abort_unless(PracticeExams::ready(), 404);
        $a = DB::table('practice_attempts')->where('id', (int) $id)->where('student_id', (int) Session::get('id'))->first();
        abort_unless($a, 404);
        return $a;
    }

    private function exam($id)
    {
        abort_unless(PracticeExams::ready(), 404);
        $e = DB::table('practice_exams')->where('id', (int) $id)->first();
        abort_unless($e, 404);
        return $e;
    }
}
