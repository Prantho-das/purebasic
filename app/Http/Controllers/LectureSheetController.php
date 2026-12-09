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

        return view('admin.lecture.all', compact('allsheet', 'tab', 'q', 'subject', 'batch', 'chapter', 'nobatch', 'counts',
            'noBatchCount', 'lectureBatches', 'batches', 'currentBatches', 'subjects', 'chapterName'));
    }

    public function addSheet()
    {
        $data = Membership::where('status', 1)->get();
        
        $lastSerial = LectureSheet::where('cp_id', 1)->latest('id')->value('video_id');
        
        return view('admin.lecture.add', compact('data', 'lastSerial'));
    }

    public function sheetUploads(Request $request)
    {
        $this->validate($request, [
            'title' => 'required',
            'batch' => 'required',

        ], [
            'title.required' => 'Please enter title',
            'batch.required' => 'Please enter batch',

        ]);

        $data = [];
        $data['date_time'] = $request->dateTime;
        $data['title'] = $request->title;
        $data['category'] = $request->category;
        $data['cp_id'] = $request->cp_id;
        $data['position'] = $request->position;
        $data['levell'] = $request->levell;
        $data['video'] = '<iframe width="560" height="315" src="https://www.youtube.com/embed/' . $request->youtube_video_id . '" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
        $data['youtube_video_id'] = $request->youtube_video_id;
        $data['links'] = $request->links;
        $data['v_link'] = $request->v_link;
        $data['pdf'] = $request->pdf;
        $data['video_id'] = $request->video_id;
        $data['clinical_case'] = $request->clinical_case;
        $data['price'] = $request->price;


        $data['created_at'] = Carbon:: now()->toDateTime();


        if ($request->has('lc_image') && $request->has('lc_video')) {
            $image = $request->file('lc_image');
            $video = $request->file('lc_video');

            $imageName = SafeUpload::image($image, 'uploads/video', 'lc_image', 'lc_image');
            $videoName = SafeUpload::save($video, 'uploads/video', 'lc_video', SafeUpload::VIDEOS, 'lc_video');

            $data['thumb'] = $imageName;
            $data['lc_video'] = $videoName;
        }

        if (isset($request->member_type)) {
            $data['member_type'] = 'free';
        } else {
            $data['member_type'] = 'premium';
        }

        if (isset($request->isExam))
        {
            $data['isExam'] = $request->isExam;
        }
        else
        {
            $data['isExam'] = null;
        }


        $sheet = LectureSheet::insertGetId($data);
        foreach ($request->batch as $key => $batch) {
            LectureBatch::insert([
                'lecture_id' => $sheet,
                'membershipe_id' => $batch,
            ]);
        }


        if ($sheet) {
            session()->flash('success', 'value');
            return redirect('/admin/lecture-sheet');
        } else {
            session()->flash('error', 'value');
            return back();
        }

    }

    public function editSheet($id)
    {
        $tak = LectureSheet:: where('status', 1)->where('id', $id)->first();
        $dataa = Membership:: where('status', 1)->get();
        $datas = Membership:: where('status', 1)->get();
        return view('admin.lecture.edit', compact('tak', 'dataa', 'datas'));
    }

    public function sheetUpdate(Request $request)
    {

        $id = $request->id;
        $data = [];
        $data['date_time'] = $request->dateTime;
        $data['title'] = $request->title;
        $data['category'] = $request->category;
        $data['cp_id'] = $request->cp_id;
        $data['position'] = $request->position;
        $data['levell'] = $request->levell;
        $data['video'] = $request->video;
        $data['youtube_video_id'] = $request->youtube_video_id;
        $data['links'] = $request->links;
        $data['v_link'] = $request->v_link;
        $data['pdf'] = $request->pdf;
        $data['video_id'] = $request->video_id;
        $data['created_at'] = Carbon:: now()->toDateTime();
        $data['clinical_case'] = $request->clinical_case;
        $data['price'] = $request->price;



        if ($request->file('pdf')) {
            $filename = SafeUpload::save($request->file('pdf'), 'uploads/pdf', time() . '_', SafeUpload::PDF, 'pdf');

            $data['pdf'] = $filename;
        }


        if ($request->has('lc_image') && $request->has('lc_video')) {
            $image = $request->file('lc_image');
            $video = $request->file('lc_video');

            $imageName = SafeUpload::image($image, 'uploads/video', 'lc_image', 'lc_image');
            $videoName = SafeUpload::save($video, 'uploads/video', 'lc_video', SafeUpload::VIDEOS, 'lc_video');

            $data['thumb'] = $imageName;
            $data['lc_video'] = $videoName;
        }
        if (isset($request->member_type)) {
            $data['member_type'] = 'free';
        } else {
            $data['member_type'] = 'premium';
        }

        if (isset($request->isExam))
        {
            $data['isExam'] = $request->isExam;
        }
        else
        {
            $data['isExam'] = null;
        }


        $sheet = LectureSheet::where('id', $id)->update($data);

        LectureBatch::where('lecture_id', $id)->delete();

        foreach ($request->batch as $key => $batch) {
            LectureBatch::insert([
                'lecture_id' => $id,
                'membershipe_id' => $batch,
            ]);
        }


        if ($sheet) {
            session()->flash('success', 'value');
            return redirect('/admin/lecture-sheet');
        } else {
            session()->flash('error', 'value');
            return back();
        }

    }

    public function viewSheet($id)
    {
        $data = LectureSheet:: where('status', 1)->where('id', $id)->first();
        return view('admin.lecture.view', compact('data'));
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


    public function youtubevideoidupdate()
    {
        $total_left = LectureSheet:: where('status', 1)->where('youtube_video_id', '')->count();
        $taks = LectureSheet:: where('status', 1)->where('youtube_video_id', '')->limit(20)->latest()->get();
        return view('admin.lecture.youtubeidedit', compact('taks', 'total_left'));
    }

    public function youtubevideoidsubmit(Request $request)
    {
        if ($request->has('id')) {
            $ids = $request->id;
            $youtube_video_ids = $request->youtube_video_id;
            foreach ($ids as $id) {
                $is_exist = LectureSheet::find($id);

                if ($is_exist) {
                    if (!empty($youtube_video_ids[$id])) {
                        $is_exist->youtube_video_id = $youtube_video_ids[$id];
                        $is_exist->save();
                    }

                }
            }
        }

        return redirect('/admin/edit/lecturesheetupdate');
    }
}
