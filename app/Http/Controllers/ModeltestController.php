<?php

namespace App\Http\Controllers;

use App\Membership;
use App\Modeltest;
use App\ModeltestBatch;
use App\Option;
use App\Question;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;


class ModeltestController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

// all model test
    /** Exam list: search, batch, type and pattern filters; question, attempt and batch counts per exam. */
    public function allmodel(Request $request)
    {
        $q = trim((string) $request->query('q', $request->query('search', '')));
        $batch = ctype_digit((string) $request->query('batch')) ? (int) $request->query('batch') : null;
        $type = in_array($request->query('type'), ['Premium', 'Free', 'none'], true) ? $request->query('type') : '';
        $pattern = mb_substr(trim((string) $request->query('pattern', '')), 0, 100);
        $show = $request->query('show') === 'hidden' ? 'hidden' : 'shown';
        $visibleCounts = DB::table('modeltests')->whereNull('subject')->selectRaw('sum(status = 1) as shown, sum(status <> 1) as hidden')->first();

        $model = DB::table('modeltests as m')
            ->where('m.status', $show === 'hidden' ? '<>' : '=', 1)->whereNull('m.subject')
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('m.name', 'like', '%' . addcslashes($q, '%_\\') . '%');
                    if (ctype_digit($q)) {
                        $x->orWhere('m.id', (int) $q);
                    }
                });
            })
            ->when($batch, function ($w) use ($batch) {
                $w->whereExists(function ($x) use ($batch) {
                    $x->select(DB::raw(1))->from('modeltest_batches as mb')->whereColumn('mb.modeltest_id', 'm.id')->where('mb.membershipe_id', $batch);
                });
            })
            ->when($type === 'none', function ($w) {
                $w->whereNotIn('m.exam_type', ['Premium', 'Free']);
            })
            ->when($type === 'Premium' || $type === 'Free', function ($w) use ($type) {
                $w->where('m.exam_type', $type);
            })
            ->when($pattern !== '', function ($w) use ($pattern) {
                $w->where('m.exam_pattern', $pattern);
            })
            ->select('m.id', 'm.name', 'm.exam_type', 'm.exam_pattern', 'm.exam_in_minutes', 'm.ex_time', 'm.created_at')
            ->selectSub(DB::table('questions as qn')->selectRaw('count(*)')->whereColumn('qn.modeltest_id', 'm.id'), 'questions')
            ->selectSub(DB::table('modeltest_answers as a')->selectRaw('count(*)')->whereColumn('a.modeltest_id', 'm.id'), 'attempts')
            ->orderBy('m.id', 'desc')
            ->paginate(50);
        $model->appends(array_filter(['q' => $q, 'batch' => $batch, 'type' => $type, 'pattern' => $pattern, 'show' => $show === 'hidden' ? 'hidden' : null]));

        $ids = $model->pluck('id')->all();
        $examBatches = $ids ? DB::table('modeltest_batches')->whereIn('modeltest_id', $ids)->get(['modeltest_id', 'membershipe_id'])->groupBy('modeltest_id') : collect();
        $batchNames = DB::table('memberships')->pluck('plan', 'id');
        $currentBatches = DB::table('memberships')->where('status', 1)->orderBy('id', 'desc')->get(['id', 'plan']);
        $patterns = DB::table('modeltests')->whereNotNull('exam_pattern')->distinct()->orderBy('exam_pattern')->pluck('exam_pattern');

        return view('admin.modeltest.all', compact('model', 'q', 'batch', 'type', 'pattern', 'show', 'visibleCounts', 'examBatches', 'batchNames', 'currentBatches', 'patterns'));
    }

    // questions
    public function all_questions($id)
    {
        $question = Question::where('modeltest_id', $id)->get();
        return view('admin.question.all', compact('question', 'id'));
    }


    public function add_questions($id)
    {
        $model = Modeltest::where('id', $id)->first();
        return view('admin.question.add', compact('model'));
    }

    public function add_submit_questions(Request $request, $id)
    {
        // return $request;
        $data = [];
        $data['question'] = $request->name;
        $data['detailss'] = $request->detailss;
        $data['solve_link'] = $request->solve_link;
        $data['modeltest_id'] = $id;
        $data['is_multi'] = (bool)$request->is_multi;

        $create = Question::insertGetId($data);
        foreach ($request->option as $key => $data) {
            $curre = 0;
            if (isset($data['correct'])) {
                $curre = 1;
            }
            Option::insert([
                'question_id' => $create,
                'modeltest_id' => $id,
                'option' => $data['option'],
                'correct_or_not' => $curre,
            ]);
        }


        if ($create) {
            session()->flash('success', 'value');
            return redirect()->back()->with('success', 'Successfully Added!!');
        } else {
            return redirect()->back()->with('error', 'Please try again!');
        }
    }


    public function edit_questions($id)
    {
        $data = Question::where('id', $id)->first();
        return view('admin.question.edit', compact('data', 'id'));
    }


    public function edit_submit_questions(Request $request, $id)
    {
        $que = Question::where('id', $id)->first();
        $mult = $request->is_multi;

        $data = [];
        $data['question'] = $request->name;
        $data['detailss'] = $request->detailss;
        $data['solve_link'] = $request->solve_link;
        $data['modeltest_id'] = $que->modeltest_id;

        if (isset($mult)) {
            $data['is_multi'] = 1;
        } else {
            $data['is_multi'] = 0;
        }


        $create = Question::where('id', $id)->update($data);

        Option::where('question_id', $id)->delete();

        foreach ($request->option as $key => $data) {
            $curre = 0;
            if (isset($data['correct'])) {
                $curre = 1;
            }
            Option::insert([
                'question_id' => $que->id,
                'modeltest_id' => $que->modeltest_id,
                'option' => $data['option'],
                'correct_or_not' => $curre,
            ]);
        }
        if ($create) {
            session()->flash('edit', 'value');
            return redirect()->back()->with('success', 'Successfully Eidt!!');
        } else {
            return redirect()->back()->with('error', 'Please try again!');
        }
    }


    // option

    public function delete_questions($id)
    {
        $data = Question::where('id', $id)->delete();
        if ($data) {
            session()->flash('delete', 'value');
            return back();
        } else {
            return back();
        }
    }

    /** Options of one question ($id = question id); linked from the option add/edit pages. */
    public function all_option($id)
    {
        $option = Option::where('question_id', $id)->orderBy('id')->get();
        return view('admin.option.all', compact('option', 'id'));
    }

    public function edit_option($id)
    {
        $option = Option::where('id', $id)->first();
        return view('admin.option.edit', compact('option', 'id'));
    }


    public function update_option(Request $request, $id)
    {
        $curre = $request->is_curract;

        $data = [];
        $data['option'] = $request->name;

        if (isset($curre)) {
            $data['correct_or_not'] = 1;
        } else {
            $data['correct_or_not'] = 0;
        }

        $create = Option::where('id', $id)->update($data);
        if ($create) {
            session()->flash('edit', 'value');
            return redirect()->back()->with('success', 'Successfully Added!!');
        } else {
            return redirect()->back()->with('error', 'Please try again!');
        }

    }

    public function add_option($id)
    {
        return view('admin.option.add', compact('id'));
    }

    public function add_submit_option(Request $request, $id)
    {
        $this->validate($request, [
            'name' => 'required|max:190',
        ]);

        $question = Question::where('id', $id)->first();
        if ($question->is_multi == 0) {
            $find_correct = Option::where('question_id', $question->id)->where('correct_or_not', 1)->first();
            if ($find_correct) {
                $create = Option::insert([
                    'option' => $request->name,
                    'question_id' => $id,
                    'modeltest_id' => $question->modeltest_id,
                    'correct_or_not' => 0,
                    'created_at' => Carbon:: now()->toDateTimeString(),
                ]);

                if ($create) {
                    session()->flash('success', 'value');
                    return redirect()->back()->with('success', 'Successfully Added!!');
                } else {
                    return redirect()->back()->with('error', 'Please try again!');
                }
            } else {
                $create = Option::insert([
                    'option' => $request->name,
                    'question_id' => $id,
                    'modeltest_id' => $question->modeltest_id,
                    'correct_or_not' => (bool)$request->is_curract,
                    'created_at' => Carbon:: now()->toDateTimeString(),
                ]);

                if ($create) {
                    return redirect()->back()->with('success', 'Successfully Added!!');
                } else {
                    return redirect()->back()->with('error', 'Please try again!');
                }
            }
        } else {
            $create = Option::insert([
                'option' => $request->name,
                'question_id' => $id,
                'modeltest_id' => $question->modeltest_id,
                'correct_or_not' => (bool)$request->is_curract,
                'created_at' => Carbon:: now()->toDateTimeString(),
            ]);

            if ($create) {
                return redirect()->back()->with('success', 'Successfully Added!!');
            } else {
                return redirect()->back()->with('error', 'Please try again!');
            }
        }

    }


    public function addQuestionsToTest(Request $request)
    {
        if ($request->question && count($request->question) > 0) {
            $validate_questions_options = $this->validateQuestionsOptions();
            if ($validate_questions_options->fails()) {
                return redirect()->back()->withErrors($validate_questions_options)->withInput();
            }
            Question::where('modeltest_id', $request->modeltest_id)->delete();
            Option::where('modeltest_id', $request->modeltest_id)->delete();
            $i = 0;
            foreach ($request->question as $single_question) {
                $question_array = array(
                    'modeltest_id' => $request->modeltest_id,
                    'question' => $request->question[$i],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                );
                $question = Question::create($question_array);
                $question_id = $question->id;
                $options = [
                    [
                        'question_id' => $question_id,
                        'modeltest_id' => $request->modeltest_id,
                        'option' => $request->option1[$i],
                        'correct_or_not' => ($request->right_option[$i] == '1') ? 1 : 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'question_id' => $question_id,
                        'modeltest_id' => $request->modeltest_id,
                        'option' => $request->option2[$i],
                        'correct_or_not' => ($request->right_option[$i] == '2') ? 1 : 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'question_id' => $question_id,
                        'modeltest_id' => $request->modeltest_id,
                        'option' => $request->option3[$i],
                        'correct_or_not' => ($request->right_option[$i] == '3') ? 1 : 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'question_id' => $question_id,
                        'modeltest_id' => $request->modeltest_id,
                        'option' => $request->option4[$i],
                        'correct_or_not' => ($request->right_option[$i] == '4') ? 1 : 0,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]
                ];
                Option::insert($options);
                $i++;

            }
            return redirect()->back()->with('success', 'Successfully Added!!');
        } else {
            return redirect()->back()->with('error', 'Please Add Some Questions!!');
        }
    }

    public function getLectures(Request $request)
    {
        $lectureData = DB::table('lecture_batches as lb')
            ->leftJoin('lecture_sheets as ls', 'lb.lecture_id', '=', 'ls.id')
            ->select('ls.id', 'ls.title')
            ->where('lb.membershipe_id', '=', $request->batch_id)
            ->orderBy('ls.id', 'desc')
            ->get();

        if (count($lectureData) > 0)
        {
            return response()->json($lectureData);
        }
    }

    const PATTERNS = ['Regular exam' => 'Regular exam', 'BCS' => 'BCS', 'Lecture' => 'Lecture quiz', 'Clinical Case' => 'Clinical case', 'Foreign exam' => 'Foreign exam'];

    public function addmodel(Request $request)
    {
        $exam = new Modeltest();
        $exam->forceFill(['exam_pattern' => 'Regular exam', 'exam_type' => 'Premium', 'serial' => 0, 'status' => 1]);
        $linked = $request->filled('batch') ? [(int) $request->batch] : [];
        return $this->examForm($exam, $linked);
    }

    public function modelUploads(Request $request)
    {
        $data = $this->examData($request, null);
        $batches = $this->examBatches($request);
        $now = Carbon::now()->toDateTimeString();
        $id = DB::transaction(function () use ($data, $batches, $now) {
            $id = DB::table('modeltests')->insertGetId($data + ['status' => 1, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($batches as $b) {
                DB::table('modeltest_batches')->insert(['modeltest_id' => $id, 'membershipe_id' => $b, 'lecture_id' => null, 'created_at' => $now, 'updated_at' => $now]);
            }
            return $id;
        });
        \App\Services\Admin\ActivityLog::record('exam.create', 'modeltests', $id, null, $data + ['batches' => $batches]);

        return redirect('/admin/edit/modeltest/' . $id)->with('success', 'Exam “' . str_limit($data['name'], 60) . '” added. Next, add its questions.');
    }

    /** The old read-only page is replaced by the edit form. */
    public function viewtest($id)
    {
        return redirect('/admin/edit/modeltest/' . (int) $id);
    }

    public function edittest($id)
    {
        $exam = Modeltest::findOrFail($id);
        $linked = DB::table('modeltest_batches')->where('modeltest_id', $exam->id)->where(function ($w) { $w->whereNull('lecture_id')->orWhere('lecture_id', 0); })
            ->pluck('membershipe_id')->map(function ($v) { return (int) $v; })->unique()->values()->all();
        return $this->examForm($exam, $linked);
    }

    /**
     * Save an edit. Batch links change one by one (before, all were deleted and re-added, and an empty choice crashed
     * half-way). Links to a lecture are left alone; a link saved with lecture 0 by the old add form, which kept the exam
     * off the batch's exam list, is set to none.
     */
    public function testUpdate(Request $request)
    {
        $exam = Modeltest::findOrFail((int) $request->input('id'));
        $data = $this->examData($request, $exam);
        $wanted = $this->examBatches($request);
        $rows = DB::table('modeltest_batches')->where('modeltest_id', $exam->id)->where(function ($w) { $w->whereNull('lecture_id')->orWhere('lecture_id', 0); })->get();
        $current = $rows->pluck('membershipe_id')->map(function ($v) { return (int) $v; })->unique()->values()->all();
        $add = array_values(array_diff($wanted, $current));
        $remove = array_values(array_diff($current, $wanted));
        $zeroFix = $rows->where('lecture_id', 0)->whereNotIn('membershipe_id', $remove)->pluck('id')->all();

        $before = [];
        $after = [];
        foreach ($data as $col => $value) {
            if ((string) $exam->getOriginal($col) !== (string) $value) {
                $before[$col] = $exam->getOriginal($col);
                $after[$col] = $value;
            }
        }
        $now = Carbon::now()->toDateTimeString();
        DB::transaction(function () use ($exam, $after, $add, $remove, $zeroFix, $now) {
            if ($after) {
                DB::table('modeltests')->where('id', $exam->id)->update($after + ['updated_at' => $now]);
            }
            if ($remove) {
                DB::table('modeltest_batches')->where('modeltest_id', $exam->id)->whereIn('membershipe_id', $remove)
                    ->where(function ($w) { $w->whereNull('lecture_id')->orWhere('lecture_id', 0); })->delete();
            }
            if ($zeroFix) {
                DB::table('modeltest_batches')->whereIn('id', $zeroFix)->update(['lecture_id' => null, 'updated_at' => $now]);
            }
            foreach ($add as $b) {
                DB::table('modeltest_batches')->insert(['modeltest_id' => $exam->id, 'membershipe_id' => $b, 'lecture_id' => null, 'created_at' => $now, 'updated_at' => $now]);
            }
        });
        if ($after || $add || $remove || $zeroFix) {
            \App\Services\Admin\ActivityLog::record('exam.update', 'modeltests', $exam->id,
                $before + ($remove ? ['batches_removed' => $remove] : []),
                $after + ($add ? ['batches_added' => $add] : []) + ($zeroFix ? ['batch_links_fixed' => count($zeroFix)] : []));
        }

        return redirect('/admin/edit/modeltest/' . $exam->id)->with('success', ($after || $add || $remove || $zeroFix) ? 'Exam saved.' : 'Nothing changed.');
    }

    private function examForm(Modeltest $exam, array $linked)
    {
        $batches = Membership::where('status', 1)->orWhereIn('id', $linked ?: [0])->orderBy('id', 'desc')->get(['id', 'plan', 'status']);
        $questions = $exam->exists ? DB::table('questions')->where('modeltest_id', $exam->id)->count() : 0;
        $attempts = $exam->exists ? DB::table('modeltest_answers')->where('modeltest_id', $exam->id)->count() : 0;
        $lectures = $exam->exists ? DB::table('lecture_sheets')->where('isExam', (string) $exam->id)->where('status', 1)->get(['id', 'title']) : collect();
        return view('admin.modeltest.form', compact('exam', 'linked', 'batches', 'questions', 'attempts', 'lectures'));
    }

    private function examBatches(Request $request)
    {
        return collect((array) $request->input('batch'))->map(function ($v) { return (int) $v; })->filter()->unique()->values()->all();
    }

    /** Validated columns. Old values that don't fit the lists (e.g. type "0", time "00") are kept while unchanged. */
    private function examData(Request $request, $exam)
    {
        $same = function ($f) use ($request, $exam) { return $exam && trim((string) $request->input($f)) === (string) $exam->getOriginal($f); };
        $patterns = array_keys(self::PATTERNS);
        $types = ['Premium', 'Free'];
        $this->validate($request, [
            'name'            => 'required|string|max:255',
            'exam_pattern'    => $same('exam_pattern') ? 'nullable|string' : 'required|in:' . implode(',', $patterns),
            'exam_type'       => $same('exam_type') ? 'nullable|string' : 'required|in:' . implode(',', $types),
            'exam_in_minutes' => $same('exam_in_minutes') ? 'nullable' : 'required|integer|min:1|max:10000',
            'ex_time'         => $same('ex_time') ? 'nullable' : 'required|integer|min:1|max:1440',
            'serial'          => 'nullable|integer|min:0|max:100000',
            'solve_shet'      => 'nullable|string|max:255',
            'batch'           => 'required|array|min:1',
            'batch.*'         => 'integer|exists:memberships,id',
        ], [
            'name.required'            => 'Please enter the exam name.',
            'exam_in_minutes.required' => 'Enter the total marks.',
            'ex_time.required'         => 'Enter the time in minutes.',
            'batch.required'           => 'Tick at least one batch; students see exams of their batch.',
        ]);
        $solve = trim((string) $request->input('solve_shet'));
        return [
            'name'            => trim($request->input('name')),
            'exam_pattern'    => (string) $request->input('exam_pattern'),
            'exam_type'       => (string) $request->input('exam_type'),
            'exam_in_minutes' => (int) $request->input('exam_in_minutes'),
            'ex_time'         => trim((string) $request->input('ex_time')),
            'serial'          => (int) $request->input('serial'),
            'solve_shet'      => $solve === '' ? 'null' : $solve,   // the result pages hide the button for 'null'
        ];
    }

    /**
     * Hide an exam from students (status 0) or show it again (status 1). Hidden exams leave every student
     * list and can't be started; results and solve sheets of past attempts stay. Nothing else changes.
     */
    public function setVisibility(Request $request, $id)
    {
        $m = DB::table('modeltests')->where('id', $id)->first();
        abort_if(!$m, 404);
        $visible = $request->input('visible') === '1' ? 1 : 0;
        if ((int) $m->status !== $visible) {
            DB::table('modeltests')->where('id', $id)->update(['status' => $visible]);
            \App\Services\Admin\ActivityLog::record($visible ? 'exam.show' : 'exam.hide', 'modeltests', (int) $id, ['status' => (int) $m->status], ['status' => $visible]);
        }
        return back()->with('success', '"' . $m->name . '" is ' . ($visible ? 'shown to students again.' : 'hidden from students.'));
    }

    /**
     * Delete an exam only while nobody has taken it: results and attempts point to it and are kept.
     * To take a taken exam out of students' view, hide it instead (setVisibility).
     */
    public function deletetest($id)
    {
        $m = DB::table('modeltests')->where('id', $id)->first();
        abort_if(!$m, 404);
        $attempts = DB::table('modeltest_answers')->where('modeltest_id', $id)->count()
            + DB::table('attent_modeltests')->where('modeltest_id', $id)->count();
        if ($attempts > 0) {
            return back()->with('error', '"' . $m->name . '" has been taken by students, so it can\'t be deleted: its results would lose their exam.');
        }
        DB::table('modeltests')->where('id', $id)->delete();
        \App\Services\Admin\ActivityLog::record('exam.delete', 'modeltests', (int) $id, (array) $m, null);

        return back()->with('success', '"' . $m->name . '" deleted.');
    }

    public function validateQuestionsOptions()
    {
        return Validator::make(request()->all(), [
            'modeltest_id' => ['required'],
            'question' => ['required'],
            'question.*' => ['required'],
            'option1' => ['required'],
            'option1.*' => ['required'],
            'option2' => ['required'],
            'option2.*' => ['required'],
            'option3' => ['required'],
            'option3.*' => ['required'],
            'option4' => ['required'],
            'option4.*' => ['required'],
            'right_option' => ['required'],
            'right_option.*' => ['required']
        ],
            [
                'question.required' => 'Question is required.',
                'option1.required' => 'Options are required.',
                'option2.required' => 'Options are required.',
                'option3.required' => 'Options are required.',
                'option4.required' => 'Options are required.',
                'right_option.required' => 'Right options are required.',

                'question.*.required' => 'Fill the questions.',
                'option1.*.required' => 'Fill the options.',
                'option2.*.required' => 'Fill the options.',
                'option3.*.required' => 'Fill the options.',
                'option4.*.required' => 'Fill the options.',
                'right_option.*.required' => 'Select Right option.',
            ]);
    }
}
