<?php

namespace App\Http\Controllers;

use App\Category;
use App\Chapter;
use App\QuestionBank;
use App\QuestionBankOption;
use App\QuestionBankQuestion;
use App\Services\Admin\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Question bank: topics (question_bank_groups) and their questions (question_bank_questions with
 * question_bank_options). A question keeps a copy of its topic's type, subject and chapter, as before.
 */
class QuestionBankController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function question_bank()
    {
        $show = request()->query('show') === 'hidden' ? 'hidden' : 'shown';
        $visibleCounts = \DB::table('question_bank_groups')->selectRaw('sum(status = 1) as shown, sum(status <> 1) as hidden')->first();
        $model = \DB::table('question_bank_groups as g')->where('g.status', $show === 'hidden' ? '<>' : '=', 1)
            ->select('g.*')
            ->selectSub(\DB::table('question_bank_questions as q')->selectRaw('count(*)')->whereColumn('q.question_bank_id', 'g.id'), 'questions')
            ->orderBy('g.subject')->orderBy('g.chapter')->orderBy('g.serial')->orderBy('g.id')
            ->get();
        return view('admin.question_bank.all', compact('model', 'show', 'visibleCounts'));
    }

    /** Hide a topic from students (status 0) or show it again (status 1). Its questions are kept. */
    public function setVisibility(\Illuminate\Http\Request $request, $id)
    {
        $g = \DB::table('question_bank_groups')->where('id', $id)->first();
        abort_if(!$g, 404);
        $visible = $request->input('visible') === '1' ? 1 : 0;
        if ((int) $g->status !== $visible) {
            \DB::table('question_bank_groups')->where('id', $id)->update(['status' => $visible]);
            \App\Services\Admin\ActivityLog::record($visible ? 'question_bank_topic.show' : 'question_bank_topic.hide', 'question_bank_groups', (int) $id, ['status' => (int) $g->status], ['status' => $visible]);
        }
        return back()->with('success', 'Topic "' . $g->name . '" is ' . ($visible ? 'shown to students again.' : 'hidden from students.'));
    }

    /** Delete a topic only while it has no questions; to take one out of students' view, hide it instead. */
    public function deletetest($id)
    {
        $g = \DB::table('question_bank_groups')->where('id', $id)->first();
        abort_if(!$g, 404);
        $n = \DB::table('question_bank_questions')->where('question_bank_id', $id)->count();
        if ($n > 0) {
            return back()->with('error', '"' . $g->name . '" still has ' . $n . ' ' . str_plural('question', $n) . '. Delete or move them first.');
        }
        \DB::table('question_bank_groups')->where('id', $id)->delete();
        \App\Services\Admin\ActivityLog::record('question_bank_topic.delete', 'question_bank_groups', (int) $id, (array) $g, null);
        return back()->with('success', 'Topic "' . $g->name . '" deleted.');
    }

    // ---------------------------------------------------------------- topics

    public function addmodel()
    {
        $topic = new QuestionBank();
        $topic->forceFill(['type' => 'PG_Dentistry', 'serial' => 0]);
        return $this->topicForm($topic);
    }

    public function modelUploads(Request $request)
    {
        $data = $this->topicData($request, null);
        $id = DB::table('question_bank_groups')->insertGetId($data + ['status' => 1, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);
        ActivityLog::record('question_bank_topic.create', 'question_bank_groups', $id, null, $data);
        return redirect('/admin/question_bank_questions/' . $id)->with('success', 'Topic “' . $data['name'] . '” added. Next, add its questions.');
    }

    public function edittest($id)
    {
        return $this->topicForm(QuestionBank::findOrFail($id));
    }

    /** Save a topic. Its questions' copies of subject and chapter follow, so the student menu stays consistent. */
    public function testUpdate(Request $request)
    {
        $topic = QuestionBank::findOrFail((int) $request->input('id'));
        $data = $this->topicData($request, $topic);
        $before = [];
        $after = [];
        foreach ($data as $col => $value) {
            if ((string) $topic->getOriginal($col) !== (string) $value) {
                $before[$col] = $topic->getOriginal($col);
                $after[$col] = $value;
            }
        }
        if ($after) {
            DB::transaction(function () use ($topic, $after) {
                DB::table('question_bank_groups')->where('id', $topic->id)->update($after + ['updated_at' => Carbon::now()]);
                $copy = array_intersect_key($after, array_flip(['type', 'subject_id', 'subject', 'chapter_id', 'chapter']));
                if ($copy) {
                    DB::table('question_bank_questions')->where('question_bank_id', $topic->id)->update($copy + ['updated_at' => Carbon::now()]);
                }
            });
            ActivityLog::record('question_bank_topic.update', 'question_bank_groups', $topic->id, $before, $after);
        }
        return redirect('/admin/edit/question_bank_topic/' . $topic->id)->with('success', $after ? 'Topic saved.' : 'Nothing changed.');
    }

    /** The old answer sheet is the question list, which marks the correct options. */
    public function solve($id)
    {
        return redirect('/admin/question_bank_questions/' . (int) $id);
    }

    private function topicForm(QuestionBank $topic)
    {
        $subjects = DB::table('categories')->where('status', 1)->orWhere('id', (int) $topic->subject_id)->orderBy('id')->get(['id', 'name']);
        $chapters = DB::table('chapters')->where('status', 1)->orWhere('id', (int) $topic->chapter_id)->orderBy('cat_id')->orderBy('serial')->orderBy('id')->get(['id', 'cat_id', 'name']);
        $questions = $topic->exists ? DB::table('question_bank_questions')->where('question_bank_id', $topic->id)->count() : 0;
        return view('admin.question_bank.form', compact('topic', 'subjects', 'chapters', 'questions'));
    }

    private function topicData(Request $request, $topic)
    {
        $this->validate($request, [
            'name'    => 'required|string|max:255',
            'subject' => 'required|integer|exists:categories,id',
            'chapter' => 'required|integer|exists:chapters,id',
            'serial'  => 'nullable|integer|min:0|max:100000',
            'type'    => 'nullable|string|max:100',
        ], ['name.required' => 'Please enter the topic name.', 'subject.required' => 'Choose the subject.', 'chapter.required' => 'Choose the chapter.']);

        $chapter = DB::table('chapters')->where('id', (int) $request->input('chapter'))->first();
        if ((string) $chapter->cat_id !== (string) (int) $request->input('subject')) {
            throw ValidationException::withMessages(['chapter' => 'This chapter belongs to another subject.']);
        }
        $type = trim((string) $request->input('type'));
        return [
            'type'       => $type === '' ? ($topic->type ?? 'PG_Dentistry') : $type,
            'name'       => trim($request->input('name')),
            'subject_id' => (int) $request->input('subject'),
            'subject'    => (string) DB::table('categories')->where('id', (int) $request->input('subject'))->value('name'),
            'chapter_id' => $chapter->id,
            'chapter'    => $chapter->name,
            'serial'     => (int) $request->input('serial'),
        ];
    }

    // ---------------------------------------------------------------- questions

    public function all_questions($id)
    {
        $topic = QuestionBank::findOrFail($id);
        $question = QuestionBankQuestion::where('question_bank_id', $topic->id)->orderBy('id')->get();
        $options = QuestionBankOption::where('question_bank_id', $topic->id)->orderBy('id')->get()->groupBy('question_id');
        $ctx = [
            'title' => $topic->name, 'meta' => trim(str_replace('_', ' ', $topic->subject) . ' · ' . $topic->chapter, ' ·'),
            'settings' => url('/admin/edit/question_bank_topic/' . $topic->id), 'add' => url('/admin/add/question_bank_questions/' . $topic->id),
            'edit' => url('/admin/edit/question_bank_questions') . '/', 'delete' => url('/admin/delete/question_bank_questions') . '/',
            'taken_note' => '',
        ];
        $taken = false;   // students don't save answers to question-bank questions
        $exam = $topic;
        return view('admin.question.all', compact('exam', 'question', 'options', 'taken', 'ctx', 'id'));
    }

    public function add_questions($id)
    {
        $topic = QuestionBank::findOrFail($id);
        $q = new QuestionBankQuestion();
        $q->forceFill(['question_bank_id' => $topic->id, 'is_multi' => 1, 'is_free' => 0]);
        return $this->questionForm($topic, $q, collect());
    }

    public function add_submit_questions(Request $request, $id)
    {
        $topic = QuestionBank::findOrFail($id);
        list($data, $opts) = $this->questionData($request, null);
        $data += ['type' => $topic->type, 'subject_id' => $topic->subject_id, 'subject' => $topic->subject, 'chapter_id' => $topic->chapter_id, 'chapter' => $topic->chapter];
        $now = Carbon::now()->toDateTimeString();
        $qid = DB::transaction(function () use ($topic, $data, $opts, $now) {
            $qid = DB::table('question_bank_questions')->insertGetId($data + ['question_bank_id' => $topic->id, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($opts as $o) {
                DB::table('question_bank_options')->insert(['question_id' => $qid, 'question_bank_id' => $topic->id, 'option' => $o['text'], 'correct_or_not' => $o['correct'], 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
            return $qid;
        });
        ActivityLog::record('question_bank_question.create', 'question_bank_questions', $qid, null, $data + ['options' => $opts]);

        $count = DB::table('question_bank_questions')->where('question_bank_id', $topic->id)->count();
        if ($request->input('next') === 'another') {
            return redirect('/admin/add/question_bank_questions/' . $topic->id)->with('success', 'Question ' . $count . ' added. Add the next one.');
        }
        return redirect('/admin/question_bank_questions/' . $topic->id)->with('success', 'Question ' . $count . ' added.');
    }

    public function edit_questions($id)
    {
        $q = QuestionBankQuestion::findOrFail($id);
        $topic = QuestionBank::find($q->question_bank_id) ?: (new QuestionBank())->forceFill(['id' => $q->question_bank_id, 'name' => 'Topic #' . $q->question_bank_id]);
        return $this->questionForm($topic, $q, QuestionBankOption::where('question_id', $q->id)->orderBy('id')->get());
    }

    /** Save a question; options are updated in place, new ones added, blank ones removed. */
    public function edit_submit_questions(Request $request, $id)
    {
        $q = QuestionBankQuestion::findOrFail($id);
        list($data, $opts) = $this->questionData($request, $q);
        $current = QuestionBankOption::where('question_id', $q->id)->get()->keyBy('id');
        $remove = $current->keys()->diff(collect($opts)->pluck('id')->filter())->values()->all();
        $now = Carbon::now()->toDateTimeString();
        $before = array_intersect_key($q->getAttributes(), $data) + ['options' => $current->map(function ($o) { return ['id' => $o->id, 'text' => $o->option, 'correct' => (int) $o->correct_or_not]; })->values()->all()];

        DB::transaction(function () use ($q, $data, $opts, $current, $remove, $now) {
            DB::table('question_bank_questions')->where('id', $q->id)->update($data + ['updated_at' => $now]);
            foreach ($opts as $o) {
                if ($o['id'] && isset($current[$o['id']])) {
                    DB::table('question_bank_options')->where('id', $o['id'])->update(['option' => $o['text'], 'correct_or_not' => $o['correct'], 'updated_at' => $now]);
                } else {
                    DB::table('question_bank_options')->insert(['question_id' => $q->id, 'question_bank_id' => $q->question_bank_id, 'option' => $o['text'], 'correct_or_not' => $o['correct'], 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
            if ($remove) {
                DB::table('question_bank_options')->where('question_id', $q->id)->whereIn('id', $remove)->delete();
            }
        });
        ActivityLog::record('question_bank_question.update', 'question_bank_questions', $q->id, $before, $data + ['options' => $opts, 'options_removed' => $remove]);

        return redirect('/admin/question_bank_questions/' . $q->question_bank_id . '#q' . $q->id)->with('success', 'Question saved.');
    }

    /** Delete a question and its options; the full rows go to the activity log. */
    public function delete_questions($id)
    {
        $q = QuestionBankQuestion::findOrFail($id);
        $opts = DB::table('question_bank_options')->where('question_id', $q->id)->get();
        DB::transaction(function () use ($q) {
            DB::table('question_bank_options')->where('question_id', $q->id)->delete();
            DB::table('question_bank_questions')->where('id', $q->id)->delete();
        });
        ActivityLog::record('question_bank_question.delete', 'question_bank_questions', $q->id, ['question' => $q->getAttributes(), 'options' => $opts->map(function ($o) { return (array) $o; })->all()], null);
        return back()->with('success', 'Question deleted.');
    }

    private function questionForm(QuestionBank $topic, QuestionBankQuestion $q, $options)
    {
        $number = $q->exists ? DB::table('question_bank_questions')->where('question_bank_id', $topic->id)->where('id', '<=', $q->id)->count()
                             : DB::table('question_bank_questions')->where('question_bank_id', $topic->id)->count() + 1;
        $ctx = [
            'back' => url('/admin/question_bank_questions/' . $topic->id),
            'action' => $q->exists ? url('/admin/edit/question_bank_questions/' . $q->id) : url('/admin/add/question_bank_questions/' . $topic->id),
            'free' => true,
        ];
        $exam = $topic;
        $taken = false;
        return view('admin.question.form', compact('exam', 'q', 'options', 'taken', 'number', 'ctx'));
    }

    /** Same rules as exam questions: MCQ any number of true options, SBA exactly one correct; at least two options. */
    private function questionData(Request $request, $q)
    {
        $this->validate($request, [
            'name'          => 'required|string|max:20000',
            'detailss'      => 'nullable|string|max:20000',
            'solve_link'    => 'nullable|string|max:255',
            'option'        => 'required|array',
            'option.*.text' => 'nullable|string|max:255',
        ], ['name.required' => 'Please enter the question.', 'option.*.text.max' => 'An option can be at most 255 characters.']);

        $multi = $request->input('is_multi') ? 1 : 0;
        $existing = $q ? QuestionBankOption::where('question_id', $q->id)->pluck('id')->map(function ($v) { return (int) $v; })->all() : [];
        $opts = [];
        foreach ((array) $request->input('option') as $row) {
            $text = trim((string) ($row['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $oid = isset($row['id']) && in_array((int) $row['id'], $existing, true) ? (int) $row['id'] : null;
            $opts[] = ['id' => $oid, 'text' => $text, 'correct' => empty($row['correct']) ? 0 : 1];
        }
        if (count($opts) < 2) {
            throw ValidationException::withMessages(['option' => 'Enter at least two options.']);
        }
        if (!$multi && collect($opts)->sum('correct') !== 1) {
            throw ValidationException::withMessages(['option' => 'A single-best-answer question needs exactly one correct option.']);
        }
        $text = function ($f) use ($request) { $v = trim((string) $request->input($f)); return $v === '' ? null : $v; };
        // Shown unescaped to students, so only clean HTML is stored (App\Support\RichText)
        $question = \App\Support\RichText::clean($request->input('name'));
        $details = \App\Support\RichText::clean($request->input('detailss'));
        if ($question === null) {
            throw ValidationException::withMessages(['name' => 'Please enter the question.']);
        }
        if (strlen((string) $details) > 65535) {   // the column's size in bytes
            throw ValidationException::withMessages(['detailss' => 'The explanation is too long.']);
        }
        return [[
            'question'   => $question,
            'detailss'   => $details,
            'solve_link' => $text('solve_link'),
            'is_multi'   => $multi,
            'is_free'    => $request->input('is_free') ? 1 : 0,
        ], $opts];
    }
}
