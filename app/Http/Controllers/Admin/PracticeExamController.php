<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\PracticeQuestion;
use App\Services\Admin\ActivityLog;
use App\Support\PracticeExams;
use App\Support\QuestionInput;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Learning → Practice exams: the exams (subject / chapter, timer, marks, who may take them),
 * their questions (the exam question form; or copied from exams and the question bank) and results.
 * Rules: App\Support\PracticeExams.
 */
class PracticeExamController extends Controller
{
    // ----- exams -------------------------------------------------------------------------------

    public function index(Request $request)
    {
        if (!PracticeExams::ready()) {
            return response()->view('admin.denied', ['need' => null, 'message' => 'Practice exams need the latest database migration (2026_12_30_000005). Run php artisan migrate on the server, then reload.'], 409);
        }
        $subject = (int) $request->input('subject');
        $q = trim((string) $request->input('q'));
        $exams = DB::table('practice_exams as e')
            ->leftJoin('categories as s', 's.id', '=', 'e.subject_id')->leftJoin('chapters as c', 'c.id', '=', 'e.chapter_id')
            ->when($subject, function ($w) use ($subject) { $w->where('e.subject_id', $subject); })
            ->when($q !== '', function ($w) use ($q) { $w->where('e.title', 'like', '%' . addcslashes($q, '%_\\') . '%'); })
            ->orderBy('e.is_active', 'desc')->orderBy('s.name')->orderBy('c.name')->orderBy('e.serial')->orderBy('e.id', 'desc')
            ->select('e.*', 's.name as subject_name', 'c.name as chapter_name')
            ->paginate(30)->appends($request->only('subject', 'q'));
        $ids = $exams->pluck('id')->all();
        $questions = DB::table('practice_questions')->whereIn('practice_exam_id', $ids ?: [0])->select('practice_exam_id', DB::raw('COUNT(*) n'))->groupBy('practice_exam_id')->pluck('n', 'practice_exam_id');
        $attempts = DB::table('practice_attempts')->whereIn('practice_exam_id', $ids ?: [0])->where('status', 'submitted')->select('practice_exam_id', DB::raw('COUNT(*) n'))->groupBy('practice_exam_id')->pluck('n', 'practice_exam_id');
        $subjects = DB::table('categories')->orderBy('serial')->orderBy('name')->pluck('name', 'id');
        return view('admin.practice_exams.index', compact('exams', 'questions', 'attempts', 'subjects', 'subject', 'q'));
    }

    public function create(Request $request)
    {
        abort_unless(PracticeExams::ready(), 409);
        $exam = (object) ['id' => null, 'title' => '', 'description' => '', 'subject_id' => $request->input('subject'), 'chapter_id' => $request->input('chapter'),
            'duration_minutes' => 30, 'sba_mark' => 1, 'sba_negative' => 0.25, 'mcq_mark' => 0.2, 'mcq_negative' => 0.05, 'pass_percent' => null,
            'access' => 'all', 'shuffle' => 0, 'show_answers' => 1, 'is_active' => 0, 'serial' => 0];
        return $this->form($exam, []);
    }

    public function store(Request $request)
    {
        abort_unless(PracticeExams::ready(), 409);
        [$data, $batches] = $this->validated($request);
        $id = DB::transaction(function () use ($data, $batches) {
            $id = DB::table('practice_exams')->insertGetId($data + ['created_by' => Auth::id(), 'updated_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
            $this->saveBatches($id, $batches);
            return $id;
        });
        ActivityLog::record('practice_exam.create', 'practice_exams', $id, null, $data + ['batches' => $batches]);
        return redirect()->route('admin.practice-exams.questions', $id)->with('success', 'Practice exam saved. Now add its questions.');
    }

    public function edit($id)
    {
        $exam = $this->exam($id);
        return $this->form($exam, PracticeExams::batchesOf($exam->id));
    }

    public function update(Request $request, $id)
    {
        $exam = $this->exam($id);
        [$data, $batches] = $this->validated($request);
        DB::transaction(function () use ($exam, $data, $batches) {
            DB::table('practice_exams')->where('id', $exam->id)->update($data + ['updated_by' => Auth::id(), 'updated_at' => now()]);
            $this->saveBatches($exam->id, $batches);
        });
        ActivityLog::record('practice_exam.update', 'practice_exams', $exam->id, (array) $exam, $data + ['batches' => $batches]);
        $taken = DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->exists();
        return redirect()->route('admin.practice-exams.edit', $exam->id)->with('success', 'Practice exam saved.' . ($taken ? ' Results already taken keep the marks they were given.' : ''));
    }

    public function toggle($id)
    {
        $exam = $this->exam($id);
        $on = !(int) $exam->is_active;
        DB::table('practice_exams')->where('id', $exam->id)->update(['is_active' => $on ? 1 : 0, 'updated_by' => Auth::id(), 'updated_at' => now()]);
        ActivityLog::record('practice_exam.' . ($on ? 'open' : 'close'), 'practice_exams', $exam->id);
        $none = $on && !DB::table('practice_questions')->where('practice_exam_id', $exam->id)->exists();
        return back()->with('success', $on ? 'Open: students can take it now.' . ($none ? ' (It has no questions yet, so students won’t see it until you add some.)' : '') : 'Closed: students no longer see it. Their results stay.');
    }

    public function destroy($id)
    {
        $exam = $this->exam($id);
        if (DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->exists()) {
            return back()->with('error', 'Students have taken this exam, so it can’t be deleted. Close it instead: students stop seeing it and results stay.');
        }
        DB::transaction(function () use ($exam) {
            $qids = DB::table('practice_questions')->where('practice_exam_id', $exam->id)->pluck('id')->all();
            DB::table('practice_options')->whereIn('question_id', $qids ?: [0])->delete();
            DB::table('practice_questions')->where('practice_exam_id', $exam->id)->delete();
            DB::table('practice_exam_batches')->where('practice_exam_id', $exam->id)->delete();
            DB::table('practice_exams')->where('id', $exam->id)->delete();
        });
        ActivityLog::record('practice_exam.delete', 'practice_exams', $exam->id, (array) $exam);
        return redirect()->route('admin.practice-exams.index')->with('success', 'Deleted “' . $exam->title . '”.');
    }

    public function results(Request $request, $id)
    {
        $exam = $this->exam($id);
        $rows = DB::table('practice_attempts as a')->join('students as s', 's.id', '=', 'a.student_id')
            ->where('a.practice_exam_id', $exam->id)->where('a.status', 'submitted')
            ->orderBy('a.submitted_at', 'desc')->orderBy('a.id', 'desc')
            ->select('a.*', 's.name', 's.student_id as sid', 's.mobile')->paginate(50);
        $all = DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('status', 'submitted');
        $stats = [
            'attempts' => (clone $all)->count(),
            'students' => (clone $all)->distinct()->count('student_id'),
            'average' => (clone $all)->avg('percentage'),
            'best' => (clone $all)->max('percentage'),
            'running' => DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('status', 'running')->count(),
        ];
        return view('admin.practice_exams.results', compact('exam', 'rows', 'stats'));
    }

    // ----- questions ---------------------------------------------------------------------------

    public function questions($id)
    {
        $exam = $this->exam($id);
        $question = PracticeQuestion::where('practice_exam_id', $exam->id)->orderBy('serial')->orderBy('id')->get();
        $options = DB::table('practice_options')->where('practice_exam_id', $exam->id)->orderBy('id')->get()->groupBy('question_id');
        $taken = $this->taken($exam->id);
        $t = PracticeExams::totals($exam);
        $ctx = [
            'title' => $exam->title,
            'meta' => PracticeExams::num($t['total']) . ' marks · ' . $exam->duration_minutes . ' min',
            'settings' => route('admin.practice-exams.edit', $exam->id), 'add' => route('admin.practice-exams.questions.create', $exam->id),
            'edit' => url('/admin/practice-exams/question') . '/', 'delete' => url('/admin/practice-exams/question-delete') . '/',
            'copy' => route('admin.practice-exams.copy', $exam->id),
            'taken_note' => 'Students have taken this practice exam. Questions can be reworded and options added, but not deleted: their answers point to them. Changing a correct answer doesn’t re-mark past results.',
        ];
        $exam->name = $exam->title;
        return view('admin.question.all', compact('exam', 'question', 'options', 'taken', 'ctx', 'id'));
    }

    public function createQuestion($id)
    {
        $exam = $this->exam($id);
        return $this->questionForm($exam, new PracticeQuestion(['is_multi' => 0]), collect());
    }

    public function storeQuestion(Request $request, $id)
    {
        $exam = $this->exam($id);
        [$data, $opts] = QuestionInput::parse($request, [], false);
        $now = Carbon::now();
        $qid = DB::transaction(function () use ($exam, $data, $opts, $now) {
            $serial = (int) DB::table('practice_questions')->where('practice_exam_id', $exam->id)->max('serial') + 1;
            $qid = DB::table('practice_questions')->insertGetId($data + ['practice_exam_id' => $exam->id, 'serial' => $serial, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($opts as $o) {
                DB::table('practice_options')->insert(['question_id' => $qid, 'practice_exam_id' => $exam->id, 'option' => $o['text'], 'correct_or_not' => $o['correct'], 'created_at' => $now, 'updated_at' => $now]);
            }
            return $qid;
        });
        ActivityLog::record('practice_question.create', 'practice_questions', $qid, null, $data + ['practice_exam_id' => $exam->id, 'options' => $opts]);
        $count = DB::table('practice_questions')->where('practice_exam_id', $exam->id)->count();
        if ($request->input('next') === 'another') {
            return redirect()->route('admin.practice-exams.questions.create', $exam->id)->with('success', 'Question ' . $count . ' added. Add the next one.');
        }
        return redirect()->route('admin.practice-exams.questions', $exam->id)->with('success', 'Question ' . $count . ' added.');
    }

    public function editQuestion($qid)
    {
        $q = PracticeQuestion::findOrFail($qid);
        $exam = $this->exam($q->practice_exam_id);
        return $this->questionForm($exam, $q, DB::table('practice_options')->where('question_id', $q->id)->orderBy('id')->get());
    }

    /** Options are updated in place: saved answers point to their ids (as for exam questions). */
    public function updateQuestion(Request $request, $qid)
    {
        $q = PracticeQuestion::findOrFail($qid);
        $taken = $this->taken($q->practice_exam_id);
        $current = DB::table('practice_options')->where('question_id', $q->id)->get()->keyBy('id');
        [$data, $opts] = QuestionInput::parse($request, $current->keys()->all(), $taken);
        $keep = collect($opts)->pluck('id')->filter()->all();
        $remove = $current->keys()->diff($keep)->values()->all();
        $now = Carbon::now();
        $before = ['question' => $q->question, 'detailss' => $q->detailss, 'solve_link' => $q->solve_link, 'is_multi' => $q->is_multi,
            'options' => $current->map(function ($o) { return ['id' => $o->id, 'text' => $o->option, 'correct' => (int) $o->correct_or_not]; })->values()->all()];
        DB::transaction(function () use ($q, $data, $opts, $current, $remove, $now) {
            DB::table('practice_questions')->where('id', $q->id)->update($data + ['updated_at' => $now]);
            foreach ($opts as $o) {
                if ($o['id'] && isset($current[$o['id']])) {
                    $old = $current[$o['id']];
                    if ($old->option !== $o['text'] || (int) $old->correct_or_not !== $o['correct']) {
                        DB::table('practice_options')->where('id', $o['id'])->update(['option' => $o['text'], 'correct_or_not' => $o['correct'], 'updated_at' => $now]);
                    }
                } else {
                    DB::table('practice_options')->insert(['question_id' => $q->id, 'practice_exam_id' => $q->practice_exam_id, 'option' => $o['text'], 'correct_or_not' => $o['correct'], 'created_at' => $now, 'updated_at' => $now]);
                }
            }
            if ($remove) {
                DB::table('practice_options')->where('question_id', $q->id)->whereIn('id', $remove)->delete();
            }
        });
        ActivityLog::record('practice_question.update', 'practice_questions', $q->id, $before, $data + ['options' => $opts, 'options_removed' => $remove]);
        return redirect(route('admin.practice-exams.questions', $q->practice_exam_id) . '#q' . $q->id)->with('success', 'Question saved.');
    }

    public function destroyQuestion($qid)
    {
        $q = PracticeQuestion::findOrFail($qid);
        if ($this->taken($q->practice_exam_id)) {
            return back()->with('error', 'Students have taken this practice exam, so its questions can’t be deleted. Reword it instead.');
        }
        $options = DB::table('practice_options')->where('question_id', $q->id)->get();
        DB::transaction(function () use ($q) {
            DB::table('practice_options')->where('question_id', $q->id)->delete();
            DB::table('practice_questions')->where('id', $q->id)->delete();
        });
        ActivityLog::record('practice_question.delete', 'practice_questions', $q->id, $q->toArray() + ['options' => $options]);
        return redirect()->route('admin.practice-exams.questions', $q->practice_exam_id)->with('success', 'Question deleted.');
    }

    // ----- copy questions ----------------------------------------------------------------------

    /** Pick questions from an exam (by name) or from the question bank (by subject / chapter). */
    public function copyForm(Request $request, $id)
    {
        $exam = $this->exam($id);
        $source = $request->input('from') === 'bank' ? 'bank' : 'exam';
        $find = trim((string) $request->input('find'));
        $examId = (int) $request->input('exam');
        $subject = (int) $request->input('subject', $exam->subject_id);
        $chapter = (int) $request->input('chapter');
        $already = DB::table('practice_questions')->where('practice_exam_id', $exam->id)->whereNotNull('copied_from')->pluck('copied_from')->all();

        $exams = collect();
        $picked = null;
        $list = collect();
        $options = collect();
        if ($source === 'exam') {
            if ($examId) {
                $picked = DB::table('modeltests')->where('id', $examId)->first();
            }
            if ($picked) {
                $list = DB::table('questions')->where('modeltest_id', $picked->id)->orderBy('id')->get();
                $options = DB::table('options')->whereIn('question_id', $list->pluck('id')->all() ?: [0])->orderBy('id')->get()->groupBy('question_id');
                $list->each(function ($q) use ($already) { $q->key = 'questions:' . $q->id; $q->copied = in_array($q->key, $already, true); });
            } else {
                $exams = DB::table('modeltests as m')
                    ->when($find !== '', function ($w) use ($find) {
                        $w->where(function ($w) use ($find) {
                            $w->where('m.name', 'like', '%' . addcslashes($find, '%_\\') . '%');
                            if (ctype_digit($find)) $w->orWhere('m.id', (int) $find);
                        });
                    })
                    ->whereExists(function ($w) { $w->select(DB::raw(1))->from('questions as q')->whereColumn('q.modeltest_id', 'm.id'); })
                    ->orderBy('m.id', 'desc')->limit(40)->get(['m.id', 'm.name', 'm.exam_pattern', 'm.status']);
                $counts = DB::table('questions')->whereIn('modeltest_id', $exams->pluck('id')->all() ?: [0])->select('modeltest_id', DB::raw('COUNT(*) n'))->groupBy('modeltest_id')->pluck('n', 'modeltest_id');
                $exams->each(function ($m) use ($counts) { $m->questions = (int) ($counts[$m->id] ?? 0); });
            }
        } else {
            $list = DB::table('question_bank_questions')->where('status', 1)
                ->when($subject, function ($w) use ($subject) { $w->where('subject_id', $subject); })
                ->when($chapter, function ($w) use ($chapter) { $w->where('chapter_id', $chapter); })
                ->orderBy('id')->limit(500)->get();
            $options = DB::table('question_bank_options')->whereIn('question_id', $list->pluck('id')->all() ?: [0])->orderBy('id')->get()->groupBy('question_id');
            $list->each(function ($q) use ($already) { $q->key = 'qb:' . $q->id; $q->copied = in_array($q->key, $already, true); });
        }
        $subjects = DB::table('categories')->orderBy('serial')->orderBy('name')->pluck('name', 'id');
        $chapters = DB::table('chapters')->where('status', 1)->orderBy('serial')->orderBy('name')->get(['id', 'cat_id', 'name']);
        return view('admin.practice_exams.copy', compact('exam', 'source', 'find', 'exams', 'picked', 'list', 'options', 'subjects', 'chapters', 'subject', 'chapter'));
    }

    public function copy(Request $request, $id)
    {
        $exam = $this->exam($id);
        $request->validate(['from' => 'required|in:exam,bank', 'ids' => 'required|array|min:1', 'ids.*' => 'integer'],
            ['ids.required' => 'Tick the questions to copy.']);
        $bank = $request->input('from') === 'bank';
        $ids = array_values(array_unique(array_map('intval', $request->input('ids'))));
        $prefix = $bank ? 'qb:' : 'questions:';
        $src = DB::table($bank ? 'question_bank_questions' : 'questions')->whereIn('id', $ids)->orderBy('id')->get();
        $opts = DB::table($bank ? 'question_bank_options' : 'options')->whereIn('question_id', $ids)->orderBy('id')->get()->groupBy('question_id');
        $already = DB::table('practice_questions')->where('practice_exam_id', $exam->id)->whereNotNull('copied_from')->pluck('copied_from')->all();
        $now = Carbon::now();
        $made = 0;
        DB::transaction(function () use ($exam, $src, $opts, $already, $prefix, $now, &$made) {
            $serial = (int) DB::table('practice_questions')->where('practice_exam_id', $exam->id)->max('serial');
            foreach ($src as $q) {
                $key = $prefix . $q->id;
                $o = $opts[$q->id] ?? collect();
                if (in_array($key, $already, true) || $o->count() < 2) continue;
                $qid = DB::table('practice_questions')->insertGetId([
                    'practice_exam_id' => $exam->id, 'serial' => ++$serial, 'question' => $q->question, 'detailss' => $q->detailss,
                    'solve_link' => $q->solve_link, 'is_multi' => (int) $q->is_multi === 1 ? 1 : 0, 'copied_from' => $key,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                foreach ($o as $row) {
                    DB::table('practice_options')->insert(['question_id' => $qid, 'practice_exam_id' => $exam->id, 'option' => (string) $row->option,
                        'correct_or_not' => (int) $row->correct_or_not ? 1 : 0, 'created_at' => $now, 'updated_at' => $now]);
                }
                $made++;
            }
        });
        ActivityLog::record('practice_question.copy', 'practice_exams', $exam->id, null, ['from' => $request->input('from'), 'ids' => $ids, 'copied' => $made]);
        $skipped = count($ids) - $made;
        return redirect()->route('admin.practice-exams.questions', $exam->id)->with('success', $made . ' ' . str_plural('question', $made) . ' copied.'
            . ($skipped ? ' ' . $skipped . ' skipped (already in this exam, or fewer than two options).' : '') . ' Copies can be edited without changing the originals.');
    }

    // ----- helpers -----------------------------------------------------------------------------

    private function form($exam, array $batches)
    {
        $subjects = DB::table('categories')->orderBy('serial')->orderBy('name')->pluck('name', 'id');
        $chapters = DB::table('chapters')->where('status', 1)->orderBy('serial')->orderBy('name')->get(['id', 'cat_id', 'name']);
        $allBatches = DB::table('memberships')->where('status', 1)->orWhereIn('id', $batches ?: [0])->orderBy('id', 'desc')->get(['id', 'plan', 'status']);
        $totals = $exam->id ? PracticeExams::totals($exam) : null;
        $taken = $exam->id ? $this->taken($exam->id) : false;
        return view('admin.practice_exams.form', compact('exam', 'batches', 'subjects', 'chapters', 'allBatches', 'totals', 'taken'));
    }

    private function validated(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string|max:5000',
            'subject_id' => 'nullable|integer|exists:categories,id',
            'chapter_id' => 'nullable|integer|exists:chapters,id',
            'duration_minutes' => 'required|integer|min:1|max:600',
            'sba_mark' => 'required|numeric|min:0|max:100',
            'sba_negative' => 'required|numeric|min:0|max:100',
            'mcq_mark' => 'required|numeric|min:0|max:100',
            'mcq_negative' => 'required|numeric|min:0|max:100',
            'pass_percent' => 'nullable|integer|min:1|max:100',
            'access' => 'required|in:' . implode(',', array_keys(PracticeExams::ACCESS)),
            'batches' => 'nullable|array',
            'batches.*' => 'integer|exists:memberships,id',
            'serial' => 'nullable|integer|min:-9999|max:9999',
        ], [
            'title.required' => 'Name the practice exam.',
            'duration_minutes.required' => 'Set the time in minutes.',
            'duration_minutes.min' => 'The time must be at least 1 minute.',
        ]);
        $subject = $request->input('subject_id') ? (int) $request->input('subject_id') : null;
        $chapter = $request->input('chapter_id') ? (int) $request->input('chapter_id') : null;
        if ($chapter) {
            $of = (int) DB::table('chapters')->where('id', $chapter)->value('cat_id');
            if ($subject && $of && $of !== $subject) {
                throw ValidationException::withMessages(['chapter_id' => 'This chapter belongs to another subject.']);
            }
            $subject = $subject ?: ($of ?: null);
        }
        $batches = array_values(array_unique(array_map('intval', (array) $request->input('batches', []))));
        if ($request->input('access') === 'batches' && !$batches) {
            throw ValidationException::withMessages(['batches' => 'Tick the batches whose students may take it.']);
        }
        return [[
            'title' => trim($request->input('title')),
            'description' => trim((string) $request->input('description')) ?: null,
            'subject_id' => $subject,
            'chapter_id' => $chapter,
            'duration_minutes' => (int) $request->input('duration_minutes'),
            'sba_mark' => round((float) $request->input('sba_mark'), 2),
            'sba_negative' => round((float) $request->input('sba_negative'), 2),
            'mcq_mark' => round((float) $request->input('mcq_mark'), 2),
            'mcq_negative' => round((float) $request->input('mcq_negative'), 2),
            'pass_percent' => $request->input('pass_percent') ? (int) $request->input('pass_percent') : null,
            'access' => $request->input('access'),
            'shuffle' => $request->input('shuffle') ? 1 : 0,
            'show_answers' => $request->input('show_answers') ? 1 : 0,
            'is_active' => $request->input('is_active') ? 1 : 0,
            'serial' => (int) $request->input('serial', 0),
        ], $request->input('access') === 'batches' ? $batches : []];
    }

    private function saveBatches($examId, array $batches)
    {
        DB::table('practice_exam_batches')->where('practice_exam_id', $examId)->delete();
        foreach ($batches as $b) {
            DB::table('practice_exam_batches')->insert(['practice_exam_id' => $examId, 'batch_id' => $b]);
        }
    }

    private function questionForm($exam, PracticeQuestion $q, $options)
    {
        $taken = $this->taken($exam->id);
        $number = $q->exists ? DB::table('practice_questions')->where('practice_exam_id', $exam->id)
                ->where(function ($w) use ($q) { $w->where('serial', '<', $q->serial)->orWhere(function ($w) use ($q) { $w->where('serial', $q->serial)->where('id', '<=', $q->id); }); })->count()
            : DB::table('practice_questions')->where('practice_exam_id', $exam->id)->count() + 1;
        $ctx = [
            'back' => route('admin.practice-exams.questions', $exam->id),
            'action' => $q->exists ? url('/admin/practice-exams/question/' . $q->id) : route('admin.practice-exams.questions.store', $exam->id),
            'free' => false,
        ];
        $exam->name = $exam->title;
        return view('admin.question.form', compact('exam', 'q', 'options', 'taken', 'number', 'ctx'));
    }

    private function taken($examId)
    {
        return DB::table('practice_attempts')->where('practice_exam_id', $examId)->exists();
    }

    private function exam($id)
    {
        abort_unless(PracticeExams::ready(), 409);
        $e = DB::table('practice_exams')->where('id', (int) $id)->first();
        abort_unless($e, 404);
        return $e;
    }
}
