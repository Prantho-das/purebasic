<?php

namespace App\Http\Controllers;

use App\Support\SafeUpload;
use App\LectureBatch;
use App\LectureSheet;
use App\Membership;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Admin\ActivityLog;

class LectureSheetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Lecture list: GET filters (title or ID, subject, chapter, batch, "in no batch") and
     * current / archived tabs. A POST from an old bookmark or form is sent to the GET list.
     */
    public function allsheet(Request $request)
    {
        if ($request->isMethod('post')) {
            return redirect(url('/admin/lecture-sheet') . '?' . http_build_query(array_filter([
                'q' => $request->input('name'), 'subject' => $request->input('subject'), 'batch' => $request->input('batch'),
            ])));
        }
        $tab = $request->query('tab') === 'archived' ? 'archived' : 'current';
        $q = trim((string) $request->query('q', $request->query('name', '')));
        $subject = mb_substr(trim((string) $request->query('subject', '')), 0, 100);
        $batch = ctype_digit((string) $request->query('batch')) ? (int) $request->query('batch') : null;
        $chapter = ctype_digit((string) $request->query('chapter')) ? (int) $request->query('chapter') : null;
        $nobatch = $request->query('show') === 'nobatch';

        $base = DB::table('lecture_sheets as l')
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('l.title', 'like', '%' . addcslashes($q, '%_\\') . '%');
                    if (ctype_digit($q)) {
                        $x->orWhere('l.id', (int) $q);
                    }
                });
            })
            ->when($subject !== '', function ($w) use ($subject) {
                $w->where('l.category', $subject);
            })
            ->when($chapter, function ($w) use ($chapter) {
                $w->where('l.cp_id', $chapter);
            })
            ->when($batch, function ($w) use ($batch) {
                $w->whereExists(function ($x) use ($batch) {
                    $x->select(DB::raw(1))->from('lecture_batches as lb')->whereColumn('lb.lecture_id', 'l.id')->where('lb.membershipe_id', $batch);
                });
            })
            ->when($nobatch, function ($w) {
                $w->whereNotExists(function ($x) {
                    $x->select(DB::raw(1))->from('lecture_batches as lb')->whereColumn('lb.lecture_id', 'l.id');
                });
            });
        $counts = (clone $base)->selectRaw('sum(l.status = 1) as current, sum(l.status = 0) as archived')->first();
        $noBatchCount = DB::table('lecture_sheets as l')->where('l.status', 1)->whereNotExists(function ($x) {
            $x->select(DB::raw(1))->from('lecture_batches as lb')->whereColumn('lb.lecture_id', 'l.id');
        })->count();

        $allsheet = $base->where('l.status', $tab === 'archived' ? 0 : 1)
            ->leftJoin('chapters as ch', 'ch.id', '=', 'l.cp_id')
            ->select('l.id', 'l.title', 'l.category', 'l.cp_id', 'l.member_type', 'l.date_time', 'l.youtube_video_id', 'l.pdf',
                'l.v_link', 'l.created_at', 'ch.name as chapter_name')
            ->orderBy('l.id', 'desc')
            ->paginate(50);
        $allsheet->appends(array_filter(['tab' => $tab === 'archived' ? 'archived' : null, 'q' => $q, 'subject' => $subject,
            'batch' => $batch, 'chapter' => $chapter, 'show' => $nobatch ? 'nobatch' : null]));

        $ids = $allsheet->pluck('id')->all();
        $lectureBatches = $ids ? DB::table('lecture_batches')->whereIn('lecture_id', $ids)->get(['lecture_id', 'membershipe_id'])->groupBy('lecture_id') : collect();
        $batches = DB::table('memberships')->pluck('plan', 'id');
        $currentBatches = DB::table('memberships')->where('status', 1)->orderBy('id', 'desc')->get(['id', 'plan']);
        $subjects = DB::table('categories')->where('status', 1)->orderBy('name')->pluck('name');
        $chapterName = $chapter ? DB::table('chapters')->where('id', $chapter)->value('name') : null;

        $noYoutubeCount = DB::table('lecture_sheets')->where('status', 1)->where(function ($w) { $w->whereNull('youtube_video_id')->orWhere('youtube_video_id', ''); })->count();
        return view('admin.lecture.all', compact('allsheet', 'tab', 'q', 'subject', 'batch', 'chapter', 'nobatch', 'counts',
            'noBatchCount', 'noYoutubeCount', 'lectureBatches', 'batches', 'currentBatches', 'subjects', 'chapterName'));
    }

    /** Add a lecture. ?chapter= and ?batch= preselect them (e.g. from the lecture list filters). */
    public function addSheet(Request $request)
    {
        $lecture = new LectureSheet();
        $lecture->category = 'Batch';
        $lecture->member_type = 'premium';
        if ($request->filled('chapter') && ($ch = DB::table('chapters')->where('id', (int) $request->chapter)->first())) {
            $lecture->cp_id = $ch->id;
            $lecture->category = DB::table('categories')->where('id', $ch->cat_id)->value('name') ?: 'Batch';
        }
        $linked = $request->filled('batch') ? [(int) $request->batch] : [];
        return $this->lectureForm($lecture, $linked);
    }

    public function sheetUploads(Request $request)
    {
        $data = $this->lectureData($request, null);
        $data += ['position' => 'Doctor', 'levell' => 'BDS', 'batch_category' => 0, 'cat_id' => 1, 'status' => 1,
                  'created_at' => Carbon::now(), 'updated_at' => Carbon::now()];
        $batches = $this->lectureBatches($request);

        $id = DB::transaction(function () use ($data, $batches) {
            $id = DB::table('lecture_sheets')->insertGetId($data);
            foreach ($batches as $b) {
                DB::table('lecture_batches')->insert(['lecture_id' => $id, 'membershipe_id' => $b]);
            }
            return $id;
        });
        ActivityLog::record('lecture.create', 'lecture_sheets', $id, null, array_diff_key($data, ['created_at' => 1, 'updated_at' => 1]) + ['batches' => $batches]);

        return redirect('/admin/edit/lecture-sheet/' . $id)->with('success', 'Lecture “' . str_limit($data['title'], 60) . '” added to ' . count($batches) . ' ' . str_plural('batch', count($batches)) . '.');
    }

    public function editSheet($id)
    {
        $lecture = LectureSheet::findOrFail($id);
        $linked = DB::table('lecture_batches')->where('lecture_id', $lecture->id)->pluck('membershipe_id')->map(function ($v) { return (int) $v; })->all();
        return $this->lectureForm($lecture, $linked);
    }

    /**
     * Save an edit. Only the batch links that were ticked off are removed and only new ones are added
     * (before, every link was deleted first, links to archived batches were lost, and an empty choice crashed half-way).
     * The creation date is no longer overwritten.
     */
    public function sheetUpdate(Request $request)
    {
        $lecture = LectureSheet::findOrFail((int) $request->input('id'));
        $data = $this->lectureData($request, $lecture);
        $wanted = $this->lectureBatches($request);
        $current = DB::table('lecture_batches')->where('lecture_id', $lecture->id)->pluck('membershipe_id')->map(function ($v) { return (int) $v; })->unique()->values()->all();
        $add = array_values(array_diff($wanted, $current));
        $remove = array_values(array_diff($current, $wanted));

        $before = [];
        $after = [];
        foreach ($data as $col => $value) {
            $old = $lecture->getOriginal($col);
            if ((string) $old !== (string) $value || ($old === null) !== ($value === null)) {
                $before[$col] = $old;
                $after[$col] = $value;
            }
        }

        DB::transaction(function () use ($lecture, $after, $add, $remove) {
            if ($after) {
                DB::table('lecture_sheets')->where('id', $lecture->id)->update($after + ['updated_at' => Carbon::now()]);
            }
            if ($remove) {
                DB::table('lecture_batches')->where('lecture_id', $lecture->id)->whereIn('membershipe_id', $remove)->delete();
            }
            foreach ($add as $b) {
                DB::table('lecture_batches')->insert(['lecture_id' => $lecture->id, 'membershipe_id' => $b]);
            }
        });

        if ($after || $add || $remove) {
            ActivityLog::record('lecture.update', 'lecture_sheets', $lecture->id,
                $before + ($remove ? ['batches_removed' => $remove] : []),
                $after + ($add ? ['batches_added' => $add] : []));
        }

        return redirect('/admin/edit/lecture-sheet/' . $lecture->id)->with('success', ($after || $add || $remove) ? 'Lecture saved.' : 'Nothing changed.');
    }

    /** The old read-only page is replaced by the edit form. */
    public function viewSheet($id)
    {
        return redirect('/admin/edit/lecture-sheet/' . (int) $id);
    }

    private function lectureForm(LectureSheet $lecture, array $linked)
    {
        $subjects = DB::table('categories')->orderBy('id')->pluck('name', 'id');
        $chapters = DB::table('chapters')->where('status', 1)->orderBy('cat_id')->orderBy('serial')->orderBy('id')->get(['id', 'cat_id', 'name']);
        if ($lecture->cp_id && !$chapters->contains('id', $lecture->cp_id)) {
            $chapters->push(DB::table('chapters')->where('id', $lecture->cp_id)->first(['id', 'cat_id', 'name']) ?: (object) ['id' => $lecture->cp_id, 'cat_id' => null, 'name' => 'Chapter #' . $lecture->cp_id]);
        }
        $batches = Membership::where('status', 1)->orWhereIn('id', $linked ?: [0])->orderBy('id', 'desc')->get(['id', 'plan', 'status']);
        $quiz = $lecture->isExam && ctype_digit((string) $lecture->isExam) ? DB::table('modeltests')->where('id', (int) $lecture->isExam)->first(['id', 'name', 'status']) : null;
        return view('admin.lecture.form', compact('lecture', 'linked', 'subjects', 'chapters', 'batches', 'quiz'));
    }

    /** Ticked batches (validated ids). */
    private function lectureBatches(Request $request)
    {
        return collect((array) $request->input('batch'))->map(function ($v) { return (int) $v; })->filter()->unique()->values()->all();
    }

    /** Validated columns => values. Fields that are not on the form (position, level, uploads) are left alone. */
    private function lectureData(Request $request, $lecture)
    {
        // A pasted YouTube address becomes its 11-character id.
        $yt = trim((string) $request->input('youtube_video_id'));
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $yt, $m)) {
            $yt = $m[1];
        }
        $request->merge(['youtube_video_id' => $yt]);

        // Old values that don't fit today's rules are accepted while they stay unchanged.
        $same = function ($f) use ($request, $lecture) { return $lecture && trim((string) $request->input($f)) === (string) $lecture->getOriginal($f); };

        $this->validate($request, [
            'title'            => 'required|string|max:255',
            'category'         => 'required|exists:categories,name',
            'cp_id'            => 'required|integer|exists:chapters,id',
            'batch'            => 'required|array|min:1',
            'batch.*'          => 'integer|exists:memberships,id',
            'youtube_video_id' => $same('youtube_video_id') ? 'nullable' : ['nullable', 'regex:/^[A-Za-z0-9_-]{11}$/'],
            'video_id'         => 'nullable|numeric|min:0|max:100000',
            'links'            => 'nullable|string|max:255',
            'v_link'           => 'nullable|string|max:255',
            'pdf'              => 'nullable|string|max:100',
            'date_time'        => 'nullable|string|max:255',
            'isExam'           => $same('isExam') ? 'nullable' : 'nullable|integer|min:1|max:999|exists:modeltests,id',
            'price'            => 'nullable|required_with:clinical_case|integer|min:0|max:1000000',
        ], [
            'category.required'     => 'Choose the subject.',
            'cp_id.required'        => 'Choose the chapter.',
            'batch.required'        => 'Tick at least one batch; students only see lectures of their batch.',
            'youtube_video_id.regex' => 'Paste a YouTube address or its 11-character video id.',
            'isExam.exists'         => 'There is no exam with this number.',
            'isExam.max'            => 'Only exams numbered up to 999 can be linked here.',
            'price.required_with'   => 'Enter the price of the clinical case.',
        ]);

        $text = function ($f) use ($request) { $v = trim((string) $request->input($f)); return $v === '' ? null : $v; };
        $data = [
            'title'            => trim($request->input('title')),
            'category'         => $request->input('category'),
            'cp_id'            => (int) $request->input('cp_id'),
            'youtube_video_id' => $yt === '' ? null : $yt,
            'links'            => $text('links'),
            'v_link'           => $text('v_link'),
            'pdf'              => $text('pdf'),
            'date_time'        => $text('date_time'),
            'isExam'           => $text('isExam'),
            'member_type'      => $request->input('free') ? 'free' : 'premium',
            'clinical_case'    => $request->input('clinical_case') ? 1 : null,
            'price'            => $request->input('clinical_case') && $text('price') !== null ? (int) $request->input('price') : null,
        ];

        // Keep the stored empty values the student pages already handle.
        if ($lecture) {
            foreach (['youtube_video_id', 'isExam', 'links', 'v_link', 'pdf', 'date_time'] as $col) {
                if ($data[$col] === null && $lecture->getOriginal($col) === '') {
                    $data[$col] = '';
                }
            }
        }

        // Serial: blank puts the lecture last in its chapter.
        $serial = $text('video_id');
        if ($serial === null) {
            $serial = ($lecture && (int) $lecture->cp_id === $data['cp_id'] && $lecture->video_id !== null)
                ? $lecture->video_id
                : (float) DB::table('lecture_sheets')->where('cp_id', $data['cp_id'])->max('video_id') + 1;
        }
        $data['video_id'] = (float) $serial;

        // The player embed is made from the YouTube id; an existing embed is kept when the id is unchanged or cleared.
        if ($yt !== '' && (!$lecture || $yt !== (string) $lecture->getOriginal('youtube_video_id') || stripos((string) $lecture->video, $yt) === false)) {
            $data['video'] = '<iframe width="560" height="315" src="https://www.youtube.com/embed/' . $yt . '" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
        } elseif (!$lecture) {
            $data['video'] = null;
        }

        return $data;
    }


    /** Archive (status 0) instead of delete: the student site shows only lectures with status 1. */
    public function deleteSheet($id)
    {
        $l = DB::table('lecture_sheets')->where('id', $id)->where('status', 1)->first();
        abort_if(!$l, 404);
        DB::table('lecture_sheets')->where('id', $id)->update(['status' => 0, 'updated_at' => Carbon::now()]);
        ActivityLog::record('lecture.archive', 'lecture_sheets', (int) $id, ['status' => 1], ['status' => 0]);
        return back()->with('success', 'Lecture archived: students no longer see it. You can restore it from the Archived tab.');
    }

    public function restoreSheet($id)
    {
        $l = DB::table('lecture_sheets')->where('id', $id)->where('status', 0)->first();
        abort_if(!$l, 404);
        DB::table('lecture_sheets')->where('id', $id)->update(['status' => 1, 'updated_at' => Carbon::now()]);
        ActivityLog::record('lecture.restore', 'lecture_sheets', (int) $id, ['status' => 0], ['status' => 1]);
        return back()->with('success', 'Lecture restored.');
    }


    /** Lectures without a YouTube id (the app needs it), 30 at a time, with the id read from the stored player when possible. */
    public function youtubevideoidupdate()
    {
        $missing = function () {
            return LectureSheet::where('status', 1)->where(function ($w) { $w->whereNull('youtube_video_id')->orWhere('youtube_video_id', ''); });
        };
        $total_left = $missing()->count();
        $taks = $missing()->orderBy('id', 'desc')->limit(30)->get(['id', 'title', 'category', 'video', 'created_at']);
        foreach ($taks as $t) {
            $t->suggested = preg_match('~youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})~', (string) $t->video, $m) ? $m[1] : '';
        }
        return view('admin.lecture.youtubeidedit', compact('taks', 'total_left'));
    }

    public function youtubevideoidsubmit(Request $request)
    {
        $saved = 0;
        $bad = [];
        foreach ((array) $request->input('youtube_video_id') as $id => $yt) {
            $yt = trim((string) $yt);
            if ($yt === '') {
                continue;
            }
            if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $yt, $m)) {
                $yt = $m[1];
            }
            $lecture = LectureSheet::where('status', 1)->find((int) $id);
            if (!$lecture || ($lecture->youtube_video_id !== null && $lecture->youtube_video_id !== '')) {
                continue;   // gone, or filled meanwhile
            }
            if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $yt)) {
                $bad[] = '#' . $lecture->id;
                continue;
            }
            $before = $lecture->youtube_video_id;
            DB::table('lecture_sheets')->where('id', $lecture->id)->update(['youtube_video_id' => $yt, 'updated_at' => Carbon::now()]);
            ActivityLog::record('lecture.youtube_id', 'lecture_sheets', $lecture->id, ['youtube_video_id' => $before], ['youtube_video_id' => $yt]);
            $saved++;
        }

        $res = redirect('/admin/edit/lecturesheetupdate')->with('success', $saved ? 'Saved ' . $saved . ' YouTube ' . str_plural('id', $saved) . '.' : 'Nothing to save.');
        return $bad ? $res->with('error', ($saved ? 'Saved ' . $saved . '. ' : '') . 'Not a YouTube address or id: ' . implode(', ', $bad) . '.') : $res;
    }
}
