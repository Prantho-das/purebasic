<?php

namespace App\Http\Controllers;

use App\Support\StudentPassword;
use App\Support\TransactionId;
use App\AttentModeltest;
use App\Banner;
use App\BatchPromotion;
use App\BatchStudent;
use App\Batchpackage;
use App\Book;
use App\Chapter;
use App\Job;
use App\LectureBatch;
use App\LectureSheet;
use App\Membership;
use App\Mentor;
use App\Modelexam;
use App\Modeltest;
use App\ModeltestBatch;
use App\Modeltest_answer;
use App\Modeltest_answer_detail;
use App\Notic;
use App\Option;
use App\Otp\Otp;
use App\Paidmember;
use App\Problem;
use App\Question;
use App\Reaply;
use App\Student;
use App\Subject;
use App\Visitor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Mail;
use PHPMailer\PHPMailer\Exception;
use Session;
use App\Category;
use App\QuestionBank;


class WebsiteController extends Controller
{



    public function start()
    {

        $publicNotice = DB::table('notices')->where('batch_id', 'public')->value('notice');

        if ($publicNotice) {
            return view('website.public_notice', compact('publicNotice'));
        }

        return redirect('/home');
    }


    public function home()
    {

        $userId = Session::get('id');

        $profile = Student::where('status', 1)->where('id', $userId)->first();

        $publicNotice = DB::table('notices')->where('batch_id', 'public')->value('notice');


        if (!empty($profile)) {
            $all = DB::table('batch_students as a')
                ->join('notices as b', function ($joinOne) {
                    $joinOne->on('a.batch_id', '=', 'b.batch_id');
                })->where('a.student_id', Session::get('id'))->where('a.enroll_status', 1)->where('a.subscription_end', '>=', NOW())->count();

            $read = DB::table('notification_history')
                ->where('user_id', Session::get('id'))->count();

            $new = $all - $read;

            if ($profile->user_type = "mentor") {
                $question_count = DB::table('posts')->where('answer_count', 0)->count();
            } else {
                $question_count = DB::table('posts')->where('user_id', $userId)->where('new_count', 1)->count();
            }
        } else {

            $new = 0;
            $question_count = 0;
        }


        return view('website.home_english', compact('new', 'question_count', 'publicNotice'));
    }

    public function searchPage(Request $request)
    {

        $batchpackages = Batchpackage::where('showing_status', 1)->latest('updated_at')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('title', 'like', '%' . $request->search . '%');
            })
            ->when($request->filled('batch_category'), function ($query) use ($request) {
                $query->where('batch_category', '=',  $request->batch_category);
            });
        if ($request->filled('limit')) {
            $batchpackages = $batchpackages->limit($request->limit ?? 15);
        }
        $batchpackages = $batchpackages->get();
        if ($request->wantsJson()) {
            return view('admin.inc.course-slide', compact('batchpackages'))->render();
        }

        return view('website.search_course', compact('batchpackages'));
    }



    public function batch_details($batch_id)
    {

        $batchpackage = Batchpackage::where('batch_id', $batch_id)->first();
        if (empty($batchpackage))
            return redirect('/')->with('message', 'No active batch found');


        $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();
        if (empty($batch_lecture))
            return redirect('/')->with('message', 'No Lecture Found');

        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');
        $lecture_with_chapter = DB::table('lecture_sheets as ls')
            ->leftJoin('chapters as cp', 'cp.id', '=', 'ls.cp_id')
            ->select('ls.id', 'ls.title', 'ls.category', 'ls.member_type', 'cp.name as chapter_name')
            ->whereIn('ls.id', $batch_lecture_ids)
            ->orderBy('ls.id')
            ->get();


        //        $lecture_group= $lecture_with_chapter->groupBy('chapter_name');
        $lecture_group = $lecture_with_chapter->groupBy(['category', function ($item) {
            return $item->chapter_name;
            return $item->member_type; //bt modification
            return $item->youtube_video_id; //bt modification
        }], $preserveKeys = true);

        $totalEnrolled = DB::table('batch_students')
            ->where('batch_id', '=', $batch_id)
            ->where('enroll_status', '=', 1)
            ->count();

        $totalLectures = DB::table('lecture_batches')
            ->where('membershipe_id', '=', $batch_id)
            ->count();

        $helpData = DB::table('help')
            ->where('batch_id', $batch_id)
            ->orderBy('serial', 'asc')
            ->get();

        $getLectureStatus = DB::table('batchpackages as bp')
            ->leftJoin('lecture_batches as lb', 'bp.batch_id', '=', 'lb.membershipe_id')
            ->leftJoin('lecture_sheets as ls', 'lb.lecture_id', '=', 'ls.id')
            ->where('bp.batch_id', '=', $batch_id)
            ->where('ls.member_type', '=', 'Free')
            ->select('ls.member_type', 'video')
            ->get();


        // The student's active courses (this one decides the enrol button; the rest mark the related cards)
        $enrolledBatchIds = [];
        if (session::get('id')) {
            $enrolledBatchIds = DB::table('batch_students')->where('student_id', '=', session::get('id'))->where('enroll_status', 1)->where('subscription_end', '>=', NOW())->pluck('batch_id')->toArray();
        }
        $enrolled = in_array($batch_id, $enrolledBatchIds);

        // Up to 3 other courses on the website, same kind (course or workshop) first
        list($sameKind, $otherKind) = Batchpackage::where('showing_status', 1)->where('batch_id', '!=', $batch_id)->latest('updated_at')->get()
            ->partition(function ($b) use ($batchpackage) { return $b->isWorkshop() === $batchpackage->isWorkshop(); });
        $related = $sameKind->concat($otherKind)->take(3)
            ->map(function ($b) use ($enrolledBatchIds) { return $b->card($enrolledBatchIds); });

        return view('website.batch_details', compact('batchpackage', 'lecture_group', 'totalEnrolled', 'totalLectures', 'helpData', 'getLectureStatus', 'enrolled', 'related'));
    }

    public function active_batches()
    {
        return $this->coursesPage(null);
    }

    public function active_batches_by_category($id)
    {
        // a switched-off category has no page of its own; its courses are still under All courses
        if (!\App\BatchCategory::where('id', $id)->where('status', 1)->exists()) {
            return redirect('/batches');
        }
        return $this->coursesPage($id);
    }

    // The courses page (/batches and /batches/category/{id}): visible packages, newest first.
    private function coursesPage($categoryId)
    {
        $query = Batchpackage::where('showing_status', 1);
        if ($categoryId !== null) {
            $query->where('batch_category', $categoryId);
        }
        $batchpackages = $query->latest('updated_at')->get();

        if (session::get('id')) {
            $enrolledBatches = DB::table('batch_students')->where('student_id', '=', session::get('id'))->where('enroll_status', 1)->where('subscription_end', '>=', NOW())->pluck('batch_id')->toArray();
        } else {
            $enrolledBatches = array();
        }

        // Category links: active categories (Admin → Categories) that have courses on the website
        $visibleIds = Batchpackage::where('showing_status', 1)->pluck('batch_category')->unique()->filter()->all();
        $categories = \App\BatchCategory::where('status', 1)->whereIn('id', $visibleIds)->orderBy('name')->get(['id', 'name']);
        $category = $categoryId !== null ? \App\BatchCategory::find($categoryId) : null;

        return view('website.active_batch_by_category', compact('batchpackages', 'enrolledBatches', 'categories', 'category', 'categoryId'));
    }


    public function free_lectures_by_category($id)
    {

        $batchpackages = Batchpackage::where('showing_status', 1)->where('batch_category', $id)->latest('updated_at')->get();

        return view('website.active_batch_by_category', compact('batchpackages'));
    }

    public function scheduleLink($batch_id)
    {

        $scheduleLink = Batchpackage::where('batch_id', $batch_id)->value("fild_5");

        return redirect($scheduleLink);
    }


    public function discussionLink($batch_id)
    {

        $discussionLink = Batchpackage::where('batch_id', $batch_id)->value("fild_6");

        return redirect($discussionLink);
    }

    public function liveLink($batch_id)
    {
        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if (!empty($hasRoot) && $hasRoot != "null") { // no package row = not a copy of another batch
            $liveLink = Batchpackage::where('batch_id', (int) $hasRoot)->value("fild_9");
        } else {

            $liveLink = Batchpackage::where('batch_id', $batch_id)->value("fild_9");
        }


        return redirect($liveLink);
    }




    /**
     * Old dashboard address. The student dashboard is /student/profile/{id} now,
     * so send the student to their own profile page.
     */
    public function index($id)
    {
        if (!session()->has('id')) {
            return redirect('/student/login');
        }
        return redirect('/student/profile/' . session()->get('id'));
    }

    public function subjects($batch_id)
    {
        $color_array = ['bg-light-white', 'bg-light-primary', 'bg-light-info', 'bg-light-success', 'bg-light-secondary', 'bg-light-o-20'];

        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if ($hasRoot !== null && $hasRoot != "null") {
            $batch_lecture = LectureBatch::where('membershipe_id', (int) $hasRoot)->get();
        } else {

            $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();
        }
        if (empty($batch_lecture)) {
            Session::flash('error', 'No subject for this Batch');
            return redirect()->back();
        }

        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');

        $subject_list = LectureSheet::whereIn('id', $batch_lecture_ids)->distinct('category')->pluck('category');

        // $items = Category::whereIn('name',$subject_list)->get();

        $categories = Category::whereIn('name', $subject_list)->where('status', 1)->get()->chunk(4);
        return view('user.subject', compact('batch_id', 'categories', 'color_array'));
    }



    public function modules($batch_id)
    {

        $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();

        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');


        $subject_list = LectureSheet::whereIn('id', $batch_lecture_ids)->distinct('category')->pluck('category');


        $categories = Category::whereIn('name', $subject_list)->where('status', 1)->get()->chunk(4);
        return view('website.module', compact('batch_id', 'categories'));
    }


    public function chapters($batch_id, $subject_id)
    {
        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if ($hasRoot !== null && $hasRoot != "null") {
            $batch_lecture = LectureBatch::where('membershipe_id', (int) $hasRoot)->get();
        } else {

            $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();
        }

        if (empty($batch_lecture)) {
            Session::flash('error', 'No Lecture for this Batch');
            return redirect()->back();
        }
        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');

        $subject_info = Category::find($subject_id);

        $startsFrom = Batchpackage::where('batch_id', $batch_id)->value("fild_8") ?? "null";

        if (empty($subject_info)) {
            Session::flash('error', 'No subject for this Batch');
            return redirect()->back();
        }
        $chapter_list = LectureSheet::whereIn('id', $batch_lecture_ids)->where('category', $subject_info->name)->distinct('cp_id')->pluck('cp_id');

        // $items = Chapter::whereIn('id',$chapter_list)->get();

        $chapters = Chapter::whereIn('id', $chapter_list)->where('status', 1)->orderBy('serial', 'asc')->get()->chunk(100);
        //        return view('website.chapter',compact('chapter','subject_id','batch_id'));
        return view('user.chapter', compact('chapters', 'subject_id', 'subject_info', 'batch_id', 'startsFrom'));
    }



    public function moduleSubcategories($batch_id, $module_id)
    {


        $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();



        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');

        $subject_info = Category::find($module_id);


        if (empty($subject_info)) {
            Session::flash('error', 'No module for this Batch');
            return redirect()->back();
        }
        $chapter_list = LectureSheet::whereIn('id', $batch_lecture_ids)->where('category', $subject_info->name)->distinct('cp_id')->pluck('cp_id');


        $chapters = Chapter::whereIn('id', $chapter_list)->where('status', 1)->orderBy('serial', 'asc')->get()->chunk(100);

        return view('website.module_subcategories', compact('chapters', 'module_id', 'subject_info', 'batch_id'));
    }





    public function not_approved_or_bought()
    {
        return view('website.not_approved_or_bought');
    }

    public function classes($batch_id, $subject_id, $chapter_id)
    {

        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");
        $isReverse = Chapter::where('id', $chapter_id)->value('is_reverse');

        if ($hasRoot !== null && $hasRoot != "null") {
            $batch_lecture_ids = LectureBatch::where('membershipe_id', (int) $hasRoot)->pluck('lecture_id');
        } else {

            $batch_lecture_ids = LectureBatch::where('membershipe_id', $batch_id)->pluck('lecture_id');
        }
        $startsFrom = Batchpackage::where('batch_id', $batch_id)->value("fild_8") ?? "null";
        #get batch Lecture ids

        if (empty($batch_lecture_ids)) {
            Session::flash('error', 'No Lecture found for selected courses');
            $info = [];
            return view('website.class_info', compact('info'));
        }

        $subject = Category::find($subject_id);
        if (empty($subject)) {
            Session::flash('error', 'Subject not found');
            return redirect()->back();
        }

        //Check user enrollment for this course

        $user_id = session()->get('id');
        $has_enrolled = BatchStudent::where('batch_id', $batch_id)->where('student_id', $user_id)->where('enroll_status', 1)->first();

        if (empty($has_enrolled)) {
            $info = LectureSheet::with('chapter')->whereIn('id', $batch_lecture_ids)->where('category', $subject->name)->where('cp_id', $chapter_id)->where('member_type', 'free')->where('status', 1)->orderBy('video_id', 'asc')->get();
        } else {

            if ($isReverse) {

                $info = LectureSheet::with('chapter')->whereIn('id', $batch_lecture_ids)->where('category', $subject->name)->where('cp_id', $chapter_id)->where('status', 1)->orderBy('video_id', 'desc')->get();
            } else {

                $info = LectureSheet::with('chapter')->whereIn('id', $batch_lecture_ids)->where('category', $subject->name)->where('cp_id', $chapter_id)->where('status', 1)->orderBy('video_id', 'asc')->get();
            }
        }

        // return view('website.class_info',compact('info','batch_id'));
        return view('user.lecture', compact('info', 'batch_id', 'subject_id', 'chapter_id', 'startsFrom'));
    }





    public function clinical_cases_list()
    {

        $info = LectureSheet::where('clinical_case', 1)->where('status', 1)->orderBy('video_id', 'desc')->get();


        return view('user.clinical_cases_list', compact('info'));
    }




    public function free_lecture()
    {
        /*if (!session()->has('id')) {
            return redirect('/');
        }*/

        $batch_1 = LectureSheet::where('levell', 'MBBS')->where('member_type', 'free')->where('status', 1)->count();
        $batch_2 = LectureSheet::where('levell', 'BDS')->where('member_type', 'free')->where('status', 1)->count();
        $batch_3 = LectureSheet::where('levell', 'BCS')->where('member_type', 'free')->where('status', 1)->count();

        $page = \App\SitePage::contentFor('free-learning');
        return view('website.free_lecture', compact('page', 'batch_1', 'batch_2', 'batch_3'));
    }


    public function free_lectures_subjects($batch_id)
    {

        $color_array = ['bg-light-white', 'bg-light-primary', 'bg-light-info', 'bg-light-success', 'bg-light-secondary', 'bg-light-o-20'];

        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if (!empty($hasRoot) && $hasRoot != "null") { // no package row = not a copy of another batch
            $batch_lecture = LectureBatch::where('membershipe_id', (int) $hasRoot)->get();
        } else {

            $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();
        }
        if (empty($batch_lecture)) {
            Session::flash('error', 'No subject for this Batch');
            return redirect()->back();
        }

        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');

        $subject_list = LectureSheet::whereIn('id', $batch_lecture_ids)->distinct('category')->pluck('category');

        // $items = Category::whereIn('name',$subject_list)->get();

        $categories = Category::whereIn('name', $subject_list)->where('status', 1)->get()->chunk(4);
        $track = $this->freeTrackName($batch_id);
        return view('user.free_lectures_subjects', compact('batch_id', 'categories', 'color_array', 'track'));
    }





    // Name of a free-lecture track for headings and breadcrumbs ("Medicine", "Dentistry", "BCS" or the batch name)
    private function freeTrackName($batch_id)
    {
        $names = [1 => 'Medicine', 2 => 'Dentistry', 3 => 'BCS'];
        if (isset($names[(int) $batch_id])) {
            $page = \App\SitePage::contentFor('free-learning')['tracks'];
            $key = ['', 'medicine', 'dentistry', 'bcs'][(int) $batch_id];
            return $page[$key . '_title'] ?: $names[(int) $batch_id];
        }
        return Membership::where('id', $batch_id)->value('plan') ?: 'Free lectures';
    }

    public function free_lectures_chapters($batch_id, $subject_id)
    {

        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if (!empty($hasRoot) && $hasRoot != "null") { // no package row = not a copy of another batch
            $batch_lecture = LectureBatch::where('membershipe_id', (int) $hasRoot)->get();
        } else {

            $batch_lecture = LectureBatch::where('membershipe_id', $batch_id)->get();
        }

        if (empty($batch_lecture)) {
            Session::flash('error', 'No Lecture for this Batch');
            return redirect()->back();
        }
        $batch_lecture_ids = $batch_lecture->pluck('lecture_id');

        $subject_info = Category::find($subject_id);

        $startsFrom = Batchpackage::where('batch_id', $batch_id)->value("fild_8");

        if (empty($subject_info)) {
            Session::flash('error', 'No subject for this Batch');
            return redirect()->back();
        }
        $chapter_list = LectureSheet::whereIn('id', $batch_lecture_ids)->where('category', $subject_info->name)->distinct('cp_id')->pluck('cp_id');

        // $items = Chapter::whereIn('id',$chapter_list)->get();

        $chapters = Chapter::whereIn('id', $chapter_list)->where('status', 1)->orderBy('serial', 'asc')->get()->chunk(100);
        //        return view('website.chapter',compact('chapter','subject_id','batch_id'));
        $track = $this->freeTrackName($batch_id);
        return view('user.free_lectures_chapters', compact('chapters', 'subject_id', 'subject_info', 'batch_id', 'startsFrom', 'track'));
    }


    public function free_lectures_classes($batch_id, $subject_id, $chapter_id)
    {

        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if (!empty($hasRoot) && $hasRoot != "null") { // no package row = not a copy of another batch
            $batch_lecture_ids = LectureBatch::where('membershipe_id', (int) $hasRoot)->pluck('lecture_id');
        } else {

            $batch_lecture_ids = LectureBatch::where('membershipe_id', $batch_id)->pluck('lecture_id');
        }
        $startsFrom = Batchpackage::where('batch_id', $batch_id)->value("fild_8");
        #get batch Lecture ids

        if (empty($batch_lecture_ids)) {
            Session::flash('error', 'No Lecture found for selected courses');
            $info = [];
            return view('website.class_info', compact('info'));
        }

        $subject = Category::find($subject_id);
        if (empty($subject)) {
            Session::flash('error', 'Subject not found');
            return redirect()->back();
        }

        //Check user enrollment for this course

        $user_id = session()->get('id');
        $has_enrolled = BatchStudent::where('batch_id', $batch_id)->where('student_id', $user_id)->where('enroll_status', 1)->first();

        if (empty($has_enrolled)) {
            $info = LectureSheet::with('chapter')->whereIn('id', $batch_lecture_ids)->where('category', $subject->name)->where('cp_id', $chapter_id)->where('member_type', 'free')->where('status', 1)->orderBy('video_id', 'asc')->get();
        } else {
            $info = LectureSheet::with('chapter')->whereIn('id', $batch_lecture_ids)->where('category', $subject->name)->where('cp_id', $chapter_id)->where('status', 1)->orderBy('video_id', 'asc')->get();
        }

        // return view('website.class_info',compact('info','batch_id'));
        $track = $this->freeTrackName($batch_id);
        $chapter = Chapter::find($chapter_id);
        return view('user.free_lectures_classes', compact('info', 'batch_id', 'subject_id', 'subject', 'chapter', 'chapter_id', 'startsFrom', 'track'));
    }






    public function free_lectures_video($batch_id, $id)
    {


        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if (!empty($hasRoot) && $hasRoot != "null") { // no package row = not a copy of another batch
            $batch_lecture_ids = LectureBatch::where('membershipe_id', (int) $hasRoot)->where('lecture_id', $id)->first();
        } else {

            $batch_lecture_ids = LectureBatch::where('membershipe_id', $batch_id)->where('lecture_id', $id)->first();
        }
            #get batch Lecture ids
        ;
        if (empty($batch_lecture_ids)) {
            //            Session::flash('error','Unauthorized access');
            //            redirect()->back();
            abort(404);
        }

        $sheet = LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);

        $subject_id = Category::where('name', $sheet->category)->first()->id;
        $track = $this->freeTrackName($batch_id);
        $startsFrom = Batchpackage::where('batch_id', $batch_id)->value('fild_8');
        return view('user.free_lectures_video', compact('sheet', 'batch_id', 'subject_id', 'track', 'startsFrom'));
    }




    public function free_exam()
    {
        /*if (!session()->has('id')) {
            return redirect('/');
        }*/

        $modeltestBatch_1 = ModeltestBatch::where('membershipe_id', 1)->pluck('modeltest_id');

        $batch_1 = Modeltest::where('status', 1)->whereIn('id', $modeltestBatch_1)->count();

        $modeltestBatch_2 = ModeltestBatch::where('membershipe_id', 2)->pluck('modeltest_id');

        $batch_2 = Modeltest::where('status', 1)->whereIn('id', $modeltestBatch_2)->count();

        $modeltestBatch_3 = ModeltestBatch::where('membershipe_id', 3)->pluck('modeltest_id');

        $batch_3 = Modeltest::where('status', 1)->whereIn('id', $modeltestBatch_3)->count();

        $page = \App\SitePage::contentFor('free-learning');
        return view('website.free_exam', compact('page', 'batch_1', 'batch_2', 'batch_3'));
    }

    public function free_classes($batch_id)
    {

        if ($batch_id == 1) {
            $level = 'MBBS';
        } elseif ($batch_id == 2) {
            $level = 'BDS';
        } else {
            $level = 'BCS';
        }

        $info = LectureSheet::where('levell', $level)->where('member_type', 'free')->where('status', 1)->orderBy('video_id', 'asc')->get();
        return view('website.free_class', compact('info', 'batch_id'));
    }






    public function lecture_video($batch_id, $id)
    {
        $hasRoot = Batchpackage::where('batch_id', $batch_id)->value("fild_7");

        if ($hasRoot !== null && $hasRoot != "null") {
            $batch_lecture_ids = LectureBatch::where('membershipe_id', (int) $hasRoot)->where('lecture_id', $id)->first();
        } else {

            $batch_lecture_ids = LectureBatch::where('membershipe_id', $batch_id)->where('lecture_id', $id)->first();
        }
            #get batch Lecture ids
        ;
        if (empty($batch_lecture_ids)) {
            //            Session::flash('error','Unauthorized access');
            //            redirect()->back();
            abort(404);
        }

        //Check user enrollment for this course
        $user_id = session()->get('id');
        $has_enrolled = BatchStudent::where('batch_id', $batch_id)->where('student_id', $user_id)->where('enroll_status', 1)->first();
        $sheet = LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);
        if (empty($has_enrolled) && $sheet->member_type == 'premium')
            abort(404);

        //start bt modification for watch count
        if ($has_enrolled) {
            $isWatched = DB::table('watch_count')
                ->where([
                    'lecture_id' => $id,
                    'user_id' => $user_id,
                    'batch_id' => $batch_id
                ])
                ->first();

            if ($isWatched == null) {
                DB::table('watch_count')
                    ->insert([
                        'lecture_id' => $id,
                        'user_id' => $user_id,
                        'batch_id' => $batch_id,
                        'count' => 1
                    ]);
            } else {
                DB::table('watch_count')
                    ->where([
                        'lecture_id' => $id,
                        'user_id' => $user_id,
                        'batch_id' => $batch_id,
                    ])
                    ->update([
                        'count' => $isWatched->count + 1
                    ]);
            }
        }
        //end bt modification for watch count


        $subject_id = Category::where('name', $sheet->category)->first()->id;
        return view('user.lecture_video', compact('sheet', 'batch_id', 'subject_id'));
    }


    public function watch_clinical_case($userId, $caseId)
    {

        $has_enrolled = DB::table('videos')
            ->where('user_id', $userId)
            ->where('clinical_case_id', $caseId)
            ->first();

        $student = Student::where('status', 1)->where('id', $userId)->first();


        $clinical_case = LectureSheet::where('id', $caseId)->where('status', 1)->first() ?? abort(404);


        if ($has_enrolled) {
            return view('user.watch_clinical_case', compact('clinical_case'));
        }

        return redirect('/updateInfo/' . $userId . '/case/' . $caseId);
    }



    public function note1($batch_id, $id)
    {



        //Check user enrollment for this course
        $user_id = session()->get('id');
        $has_enrolled = BatchStudent::where('batch_id', $batch_id)->where('student_id', $user_id)->where('enroll_status', 1)->first();
        $sheet = LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);
        if (empty($has_enrolled) && $sheet->member_type == 'premium')
            abort(404);

        return redirect($sheet->links);
    }


    public function note2($batch_id, $id)
    {



        //Check user enrollment for this course
        $user_id = session()->get('id');
        $has_enrolled = BatchStudent::where('batch_id', $batch_id)->where('student_id', $user_id)->where('enroll_status', 1)->first();
        $sheet = LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);
        if (empty($has_enrolled) && $sheet->member_type == 'premium')
            abort(404);

        return redirect($sheet->pdf);
    }


    public function pdf($batch_id, $id)
    {



        //Check user enrollment for this course
        $user_id = session()->get('id');
        $has_enrolled = BatchStudent::where('batch_id', $batch_id)->where('student_id', $user_id)->where('enroll_status', 1)->first();
        $sheet = LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);
        if (empty($has_enrolled) && $sheet->member_type == 'premium')
            abort(404);

        return redirect($sheet->v_link);
    }




    public function lecture_exam(Request $request)
    {
        $lectureId = $request->route('id');
        $examId = ModeltestBatch::where('lecture_id', $lectureId)->pluck('modeltest_id');
        $eid = null;
        foreach ($examId as $eid) {
            $eid = $eid;
        }
        $modelTest = $eid;
        return redirect()->route('question', $eid);
    }

    public function dailyExam()
    {
        $allsheet = LectureSheet::where('status', 1)->orderBy('id', 'desc')->get();

        $beststudent = Modeltest_answer::orderBy('id', 'DESC')->limit(5)->get()->sortByDesc('answered_questions');
        return view('website.exam', compact('allsheet', 'beststudent'));
    }

    public function application()
    {
        return view('website.application');
    }

    public function resultsheet()
    {
        $allresult = Modeltest_answer::orderBy('id', 'desc')->get();
        $beststudent = Modeltest_answer::orderBy('id', 'DESC')->limit(5)->get()->sortByDesc('answered_questions');
        return view('website.result', compact('allresult', 'beststudent'));
    }

    public function lecture_sheeet()
    {
        $subject = Subject::where('status', 1)->orderBy('id', 'asc')->get();
        return view('website.lecture_sheeet', compact('subject'));
    }

    public function lecture($id)
    {
        $view = LectureSheet::where('status', 1)->where('id', $id)->first();
        $allsheet = LectureSheet::where('status', 1)->orderBy('id', 'desc')->get();
        return view('website.lecture', compact('view', 'allsheet'));
    }

    public function spacialmodeltest($type)
    {
        if ($type == 'bcs-exam') {
            $type = 'BCS';
        } else {
            $type = 'Regular Exam';
        }

        $id = Session::get('id');
        $batch_ids = BatchStudent::where('student_id', $id)->where('enroll_status', 1)->select('batch_id')->get();
        if (empty($batch_ids)) {
            Session::flash('error', 'You have no enroll course');
            return redirect('/');
        }

        $batch_ids_array = $batch_ids->pluck('batch_id');
        $modeltestBatch = ModeltestBatch::whereIn('membershipe_id', $batch_ids_array)->orderBy('membershipe_id', 'desc')->get();

        if (empty($modeltestBatch)) {
            Session::flash('error', 'No Model test available');
            return redirect('/student/profile/' . $id);
        }

        $modelTestIds = $modeltestBatch->pluck('modeltest_id');
        $exams_raw = Modeltest::with('batch')->where('status', 1)->whereIn('id', $modelTestIds)->where('exam_type', $type)->orderBy('id', 'desc')->paginate(10);
        $exams = [];
        foreach ($exams_raw as $exam_raw) {
            $batch_name = [];
            foreach ($exam_raw->batch as $exam_batch) {

                if (in_array($exam_batch->id, $batch_ids_array->toArray())) {
                    $batch_name[] = $exam_batch->plan;
                }
            }

            if (!empty($batch_name)) {
                $exam_raw->batch_name = implode(',', $batch_name);
            } else {
                $exam_raw->batch_name = '';
            }
            $exams[] = $exam_raw;
        }
        return view('user.regular_exam', compact('exams', 'exams_raw', 'type'));
    }

    public function examByBatch($batch_id)
    {
        $id = Session::get('id');
        $free = ($batch_id <= 3);

        $batch_info = Membership::find($batch_id);
        if (empty($batch_info)) {
            Session::flash('error', 'Batch not found');
            return redirect('/student/profile/' . $id);
        }

        if ($batch_id > 3) {
            $batch_ids = BatchStudent::where('student_id', $id)->where('batch_id', $batch_id)->where('enroll_status', 1)->select('batch_id')->first();
            if (empty($batch_ids)) {
                Session::flash('error', 'You have no enroll course');
                return redirect('/student/profile/' . $id);
            }
        }

        $modeltestBatch = ModeltestBatch::where('membershipe_id', $batch_id)->where('lecture_id', null)->orderBy('membershipe_id', 'desc')->get();
        if (empty($modeltestBatch)) {
            Session::flash('error', 'No Model test available');
            return redirect('/student/profile/' . $id);
        }

        $modelTestIds = $modeltestBatch->pluck('modeltest_id');
        $modelTest =  Modeltest::with('batch')->where('status', 1)->whereIn('id', $modelTestIds);
        $exams_raw = $modelTest->orderBy('serial', 'asc')->paginate(300);
        //$count = $modelTest->count();

        return view('user.exam_by_batch', compact('exams_raw', 'batch_info', 'free',));
    }


    public function free_exams($batch_id)
    {


        $batch_info = Membership::find($batch_id);
        if (empty($batch_info)) {
            Session::flash('error', 'Batch not found');
        }

        if ($batch_id <= 3) {
            $free = true;
            $modeltestBatch = ModeltestBatch::where('membershipe_id', $batch_id)->where('lecture_id', null)->orderBy('membershipe_id', 'desc')->get();

            if (empty($modeltestBatch)) {
                Session::flash('error', 'No Model test available');
            }

            $modelTestIds = $modeltestBatch->pluck('modeltest_id');
            $exams_raw = Modeltest::with('batch')->where('status', 1)->whereIn('id', $modelTestIds)->where('exam_pattern', '!=', 'Clinical Case')->latest('updated_at')->paginate(10);

            return view('user.exam_by_batch', compact('exams_raw', 'batch_info', 'free'));
        }
    }


    public function clinical_cases($batch_id)
    {


        $batch_info = Membership::find($batch_id);
        if (empty($batch_info)) {
            Session::flash('error', 'Batch not found');
        }

        if ($batch_id <= 3) {
            $free = true;
            $modeltestBatch = ModeltestBatch::where('membershipe_id', $batch_id)->where('lecture_id', null)->orderBy('membershipe_id', 'desc')->get();

            if (empty($modeltestBatch)) {
                Session::flash('error', 'No Model test available');
            }

            $modelTestIds = $modeltestBatch->pluck('modeltest_id');
            $exams_raw = Modeltest::with('batch')->where('status', 1)->whereIn('id', $modelTestIds)->where('exam_pattern', '=', 'Clinical Case')->latest('updated_at')->paginate(100);

            return view('user.clinical_case_by_batch', compact('exams_raw', 'batch_info', 'free'));
        }
    }



    /**
     * True if the admin has hidden this exam and the student hasn't started it: a hidden exam can't be
     * started, but a student who already took or started it still reaches the exam, its result and solve sheet.
     */
    private function examHiddenFor($modelTest, $studentId)
    {
        return (int) $modelTest->status !== 1
            && !($studentId && Modeltest_answer::where('modeltest_id', $modelTest->id)->where('student_id', $studentId)->exists());
    }

    private function examUnavailable()
    {
        Session::flash('error', 'This exam is not available any more.');
        $back = url()->previous();
        return redirect($back && $back !== url()->current() ? $back : '/home');
    }

    public function question($id)
    {
        $student_id = Session::get('id');

        $modelTest = Modeltest::find($id) ?? abort(404);

        if ($this->examHiddenFor($modelTest, $student_id)) {
            return $this->examUnavailable();
        }

        if ($modelTest->exam_type != "Free") {

            $batch_ids = BatchStudent::where('student_id', $student_id)->where('enroll_status', 1)->select('batch_id')->get();
            if (empty($batch_ids)) {
                Session::flash('error', 'You have no enroll course');
                return redirect('/');
            }

            $batch_ids_array = $batch_ids->pluck('batch_id');
            $modeltestBatch = ModeltestBatch::whereIn('membershipe_id', $batch_ids_array)->where('modeltest_id', $id)->first();
            if (empty($modeltestBatch)) {
                Session::flash('error', 'Not a valid request');
                return redirect('/student/profile/' . $student_id);
            }
        }

        AttentModeltest::updateOrCreate([
            'student_id' => session()->get('id'),
            'modeltest_id' => $id,
        ]);


        $exam = Modelexam::where('status', 1)->where('modeltest_id', $id)->get();



        $modeltest_exite = Modeltest_answer::where('modeltest_id', $modelTest->id)->where('student_id', $student_id)->first();

        if ($modeltest_exite) {
            if ($modeltest_exite && $modeltest_exite->action_status == 1) {
                return redirect('seeAnswerResult/' . $modeltest_exite->id);
            } else {
                //                    return view('website.question', compact('modelTest'));
                return view('user.question', compact('modelTest'));
            }
        } else {
            $answer_array = [
                'student_id' => Session::get('id'),
                'modeltest_id' => $id,
                'created_at' => date('Y-m-d H:i:s')
            ];
            Modeltest_answer::updateOrCreate($answer_array);
            //                return view('website.question', compact('modelTest'));
            return view('user.question', compact('modelTest'));
        }
    }



    public function clinical_case_question($id)
    {
        $student_id = Session::get('id');

        $modelTest = Modeltest::find($id) ?? abort(404);

        if ($this->examHiddenFor($modelTest, $student_id)) {
            return $this->examUnavailable();
        }

        if ($modelTest->exam_pattern == "Clinical Case") {

            return view('user.clinical_case_question', compact('modelTest'));
        } else {
            return back();
        }
    }




    public function quiz($batch_id, $class_id, $quiz_id)
    {
        $student_id = Session::get('id');

        $modelTest = Modeltest::find($quiz_id) ?? abort(404);

        if ($this->examHiddenFor($modelTest, $student_id)) {
            return $this->examUnavailable();
        }

        if ($modelTest->exam_type != "Free") {

            $batch_ids = BatchStudent::where('student_id', $student_id)->where('enroll_status', 1)->where('batch_id', $batch_id)->get();
            if (empty($batch_ids)) {
                Session::flash('error', 'You have no enroll course');
                return redirect('/');
            }

            $lectureSheet = LectureSheet::where('id', $class_id)->where('isExam', $quiz_id)->get();
            if (empty($lectureSheet)) {
                Session::flash('error', 'Not a valid request');
                return redirect('/student/profile/' . $student_id);
            }
        }

        AttentModeltest::updateOrCreate([
            'student_id' => session()->get('id'),
            'modeltest_id' => $quiz_id,
        ]);


        $exam = Modelexam::where('status', 1)->where('modeltest_id', $quiz_id)->get();



        $modeltest_exite = Modeltest_answer::where('modeltest_id', $modelTest->id)->where('student_id', $student_id)->first();

        if ($modeltest_exite) {
            if ($modeltest_exite && $modeltest_exite->action_status == 1) {
                return redirect('seeAnswerResult/' . $modeltest_exite->id);
            } else {
                //                    return view('website.question', compact('modelTest'));
                return view('user.quiz', compact('modelTest'));
            }
        } else {

            $answer_array = [
                'student_id' => Session::get('id'),
                'modeltest_id' => $quiz_id,
                'created_at' => date('Y-m-d H:i:s')
            ];
            Modeltest_answer::updateOrCreate($answer_array);
            //                return view('website.question', compact('modelTest'));
            return view('user.quiz', compact('modelTest'));
        }
    }





    public function solve_class($id)
    {
        $student_id = Session::get('id');

        $modelTest = Modeltest::find($id) ?? abort(404);

        if ($modelTest->exam_type != "Free") {

            $batch_ids = BatchStudent::where('student_id', $student_id)->where('enroll_status', 1)->select('batch_id')->get();
            if (empty($batch_ids)) {
                Session::flash('error', 'You have no enroll course');
                return redirect('/');
            }

            $batch_ids_array = $batch_ids->pluck('batch_id');
            $modeltestBatch = ModeltestBatch::whereIn('membershipe_id', $batch_ids_array)->where('modeltest_id', $id)->first();
            if (empty($modeltestBatch)) {
                Session::flash('error', 'Not a valid request');
                return redirect('/student/profile/' . $student_id);
            }
        }

        AttentModeltest::updateOrCreate([
            'student_id' => session()->get('id'),
            'modeltest_id' => $id,
        ]);


        $exam = Modelexam::where('status', 1)->where('modeltest_id', $id)->get();



        $modeltest_exite = Modeltest_answer::where('modeltest_id', $modelTest->id)->where('student_id', $student_id)->first();

        if ($modeltest_exite) {
            if ($modeltest_exite && $modeltest_exite->action_status == 1) {
                $solveClass = $modelTest->solve_shet;
                return view('user.solve_class', compact('solveClass'));
            } else {
                //                    return view('website.question', compact('modelTest'));
                return view('user.question', compact('modelTest'));
            }
        } else {
            $answer_array = [
                'student_id' => Session::get('id'),
                'modeltest_id' => $id,
                'created_at' => date('Y-m-d H:i:s')
            ];
            Modeltest_answer::updateOrCreate($answer_array);
            //                return view('website.question', compact('modelTest'));
            return view('user.question', compact('modelTest'));
        }
    }




    public function solve_video($modelTestId, $questionId)
    {
        $student_id = Session::get('id');


        $modeltest_exite = Modeltest_answer::where('modeltest_id', $modelTestId)->where('student_id', $student_id)->first();

        if ($modeltest_exite && $modeltest_exite->action_status == 1) {

            $solveClass = Question::where('id', $questionId)->value('solve_link');
            return view('user.solve_class', compact('solveClass'));
        } else {

            return back();
        }
    }




    public function answerQuestionModeltest(Request $request)
    {

        $totalQuestions = count($request->questions);

        $answer = Modeltest_answer::where('student_id', session::get('id'))->where('modeltest_id', $request->modeltest_id)->first()->id;

        if ($request->modeltest_exam_pattern == "BCS") {
            $answered = 0;
            $unanswered = 0;
            $right = 0;
            $point = 0;
            $totalPoint = 0;
            $wrong = 0;
            $totaluncheck_count = 0;
            $totalSba = 0;
            $rightSba = 0;

            foreach ($request->questions as $key => $question) {

                if (array_key_exists('option', $question)) {
                    $answered++;
                } else {
                    $unanswered++;
                }

                $question_id_check = Question::where('id', $question['questionId'])->first();
                if ($question_id_check->is_multi == 1) {
                    $uncheck = Option::where('question_id', $question['questionId'])->where('correct_or_not', 0)->get();
                    $uncheck_count = Option::where('question_id', $question['questionId'])->where('correct_or_not', 0)->count();

                    foreach ($uncheck as $key => $addPoint) {
                        if (array_key_exists('option', $question)) {
                            foreach ($question['option'] as $key => $option) {
                                if ($option == $addPoint->id) {
                                    $uncheck_count -= 1;
                                }
                            }
                        }
                    }
                    $uncheck_count *= .4;
                    $totaluncheck_count = $totaluncheck_count + $uncheck_count;
                } else {
                    $totalSba++;
                }


                if (array_key_exists('option', $question)) {
                    foreach ($question['option'] as $key => $option) {

                        $option_id = Option::where('question_id', $question['questionId'])->where('id', $option)->first();

                        if ($option_id->correct_or_not == 1) {
                            if ($question_id_check->is_multi == 1) {
                                $point = $point + .4;
                            } else {
                                $point = $point + 1;
                                $rightSba++;
                            }
                            $right++;
                        } else {
                            $wrong++;
                        }


                        $answer_details_array = [
                            'modeltest_id' => $request->modeltest_id,
                            'modeltest_answer_id' => $answer,
                            'question_id' => $question['questionId'],
                            'answered_option_id' => $option,
                            'right_option_id' => 0,
                        ];
                        $answer_detail = Modeltest_answer_detail::insert($answer_details_array);
                    }
                } else {
                    $wrong++;
                }
            }
            $point = $point + $totaluncheck_count;
            $wrong = $wrong - $unanswered;
            $point = $point - (0.50 * $wrong);

            // return $point;
            $answer_array_for_update = [
                'exam_pattern' => $request->modeltest_exam_pattern,
                'total_questions' => $totalQuestions,
                'answered_questions' => $answered,
                'unanswered_questions' => $unanswered,
                'right_answers' => $right,
                'point' => $point,
                'wrong_answers' => $wrong,
                'total_sba' => $totalSba,
                'right_sba' => $rightSba,
                'action_status' => 1
            ];
            Modeltest_answer::where('id', $answer)->update($answer_array_for_update);
        } else {
            $totalMcq = 0;
            $totalSba = 0;
            $rightMcq = 0;
            $rightSba = 0;
            $wrongMcq = 0;
            $wrongSba = 0;
            $answered = 0;
            $unanswered = 0;
            $right = 0;
            $point = 0;
            $point_1 = 0;
            $totalPoint = 0;
            $wrong = 0;
            $totaluncheck_count = 0;
            $percentage = null;
            $pass_status = null;
            $candidate_type = null;
            $discipline = null;
            //dd(json_encode($request->modeltest_exam_pattern));

            if ($request->modeltest_exam_pattern == "Regular exam") {

                $candidate_type = $request->candidate;
                $discipline = $request->discipline;
            }

            foreach ($request->questions as $key => $question) {

                if (array_key_exists('option', $question)) {
                    $answered++;
                } else {
                    $unanswered++;
                }

                $question_id_check = Question::where('id', $question['questionId'])->first();
                if ($question_id_check->is_multi == 1) {
                    $totalMcq++;
                    $uncheck = Option::where('question_id', $question['questionId'])->where('correct_or_not', 0)->get();
                    $uncheck_count = Option::where('question_id', $question['questionId'])->where('correct_or_not', 0)->count();

                    foreach ($uncheck as $key => $addPoint) {
                        if (array_key_exists('option', $question)) {
                            foreach ($question['option'] as $key => $option) {
                                if ($option == $addPoint->id) {
                                    $uncheck_count -= 1;
                                }
                            }
                        }
                    }
                    $rightMcq = $rightMcq + $uncheck_count;
                    $uncheck_count *= .4;
                    $totaluncheck_count = $totaluncheck_count + $uncheck_count;
                } else {
                    $totalSba++;
                }


                if (array_key_exists('option', $question)) {
                    foreach ($question['option'] as $key => $option) {

                        $option_id = Option::where('question_id', $question['questionId'])->where('id', $option)->first();

                        if ($option_id->correct_or_not == 1) {
                            if ($question_id_check->is_multi == 1) {
                                $rightMcq++;
                                $point = $point + .4;
                            } else {
                                $point = $point + 2;
                                $rightSba++;
                            }
                            $right++;
                        } else {

                            if ($question_id_check->is_multi != 1) {
                                $wrongSba++;
                            }

                            $wrong++;
                        }


                        $answer_details_array = [
                            'modeltest_id' => $request->modeltest_id,
                            'modeltest_answer_id' => $answer,
                            'question_id' => $question['questionId'],
                            'answered_option_id' => $option,
                            'right_option_id' => 0,
                        ];
                        $answer_detail = Modeltest_answer_detail::insert($answer_details_array);
                    }
                } else {
                    $wrong++;
                }
            }
            $point = $point + $totaluncheck_count;

            if ($request->modeltest_exam_pattern == "Regular exam") {

                $percentage = round(100 * $point / $request->modeltest_total_mark, 1);

                if ($percentage >= 70) {

                    $pass_status = "Passed";
                } else {
                    $pass_status = "Failed";
                }
            }

            // for residency, non residency
            $point_1 = ($rightMcq * 0.2) + ($rightSba * 1) - (5 * $totalMcq - $rightMcq) * 0.05 - ($wrongSba * 0.25);

            // return $point;
            $answer_array_for_update = [
                'exam_pattern' => $request->modeltest_exam_pattern,
                'total_questions' => $totalQuestions,
                'total_mcq' => $totalMcq,
                'total_sba' => $totalSba,
                'answered_questions' => $answered,
                'unanswered_questions' => $unanswered,
                'right_answers' => $right,
                'right_mcq' => $rightMcq,
                'right_sba' => $rightSba,
                'point' => $point,
                'percentage' => $percentage,
                'pass_status' => $pass_status,
                'point_1' => $point_1,
                'wrong_answers' => $wrong,
                'action_status' => 1,
                'candidate_type' => $candidate_type,
                'discipline' => $discipline,
            ];
            Modeltest_answer::where('id', $answer)->update($answer_array_for_update);
        }
        // return $request;
        return redirect('seeAnswerResult/' . $answer);
    }

    public function seeAnswerResult($answer_id)
    {
        // Only the student who took the exam may see their answers
        $modelTestAnswer = Modeltest_answer::where('id', $answer_id)->where('student_id', Session::get('id'))->first() ?? abort(404);
        $modelTest = Modeltest::find($modelTestAnswer->modeltest_id) ?? abort(404);
        $answeredOptions =  Modeltest_answer_detail::where('modeltest_answer_id', $answer_id)->pluck('answered_option_id')->toArray();

        //        return view('website.question_answer_result', compact('modelTestAnswer', 'modelTest'));
        return view('user.question_answer', compact('modelTestAnswer', 'modelTest', 'answeredOptions'));
    }




    public function clinical_case_answer(Request $request)
    {

        $modelTest = Modeltest::find($request->modeltest_id) ?? abort(404);

        $studentInfo = Student::where('mobile', $request->mobile)->first();


        if ($request->mobile && empty($studentInfo)) {


            $data = $request->only(['mobile']);
            $student = Student::insertGetId($data);
        }


        return view('user.clinical_case_answer', compact('modelTest'));
    }

    public function seeQuizResult($quiz_id)
    {

        $quizAnswer = Modeltest_answer::where('modeltest_id', $quiz_id)->where('student_id', Session::get('id'))->first();
        return redirect('seeAnswerResult/' . $quizAnswer->id);
    }


    public function paidmember(Request $request)
    {
        $this->validate($request, [
            'id' => 'required',
            'batch_id' => 'required',
            'mar' => 'required',
            'taka' => 'required',
            'transaction' => ['required', TransactionId::rule([
                'student_id' => $request->id,
                'batch_id' => $request->batch_id,
            ])],

        ], [
            'transaction.required' => 'plase enter your transaction',

        ]);

        if (session()->get('id') != $request->id) {
            session()->flash('error', 'Unauthorized access');
            return redirect('/');
        }

        /**
         * Check Batch Info
         */

        $batch = Membership::find($request->batch_id);
        if (empty($batch)) {
            session()->flash('error', 'Batch not found');
            return redirect('/');
        }


        /**
         * Check transactions validation
         */
//        $is_already_exist = Paidmember::where('student_id',$request->id)->where('mar',$request->mar)->where('transaction',$request->transaction)->first();
//        if($is_already_exist)
//        {
//            session()->flash('error','This payment already exist');
//            return redirect('/payment/'.$request->batch_id);
//        }

        /**
         * Check transactions validation
         */
//        $has_pending_member = Paidmember::where('student_id',$request->id)->where('batch_id',$request->batch_id)->where('is_approve',0)->first();
//        if($has_pending_member)
//        {
//            session()->flash('error','You have pending payment request for this course');
//            return redirect('/payment/'.$request->batch_id);
//        }

        /**
         * enrol for batch and store payment data
         */

        $has_enrolled = BatchStudent::where('student_id', $request->id)->where('batch_id', $request->batch_id)->first();
        if (empty($has_enrolled)) {
            session()->flash('error', 'You have not enrolled for this course');
            return redirect('/batches');
        }


        //       if(($has_enrolled->paid + $request->taka)>$has_enrolled->payable)
        //       {
        //           session()->flash('error','Amount exceed than payable amount');
        //           return redirect('/payment/'.$request->batch_id);
        //       }
        $data['student_id'] = $request->id;
        $data['batch_id'] = $request->batch_id;
        $data['module_id'] = $request->module_id;
        $data['module_subcategory_id'] = $request->module_subcategory_id;
        $data['sub_id'] = $request->batch_duration_id;
        $data['transaction'] = TransactionId::clean($request->transaction);
        $data['mar'] = $request->mar;
        $data['amount'] = $request->taka;
        $data['reference_id'] = $has_enrolled->id;
        $data['created_at'] = Carbon::now()->toDateTimeString();

        //bt modification for addmission information
        session()->put('studentId', $request->id);
        session()->put('batchId', $request->batch_id);
        session()->put('subId', $request->batch_duration_id);
        session()->put('transactionId', $request->transaction);
        session()->put('mar', $request->mar);


        if ($request->batch_id == 6) {
            $data['is_approve'] = 1;
        }


        $Paidmember = Paidmember::updateOrInsert([
            'student_id' => $request->id,
            'batch_id' => $request->batch_id,
        ], $data);

        $payableAmount = DB::table('batch_duration')
            ->select('bd_fee')
            ->where('bd_id', $request->batch_duration_id)
            ->first();

        $subEndDate = DB::table('batch_duration')
            ->select('bd_duration')
            ->where('bd_id', $request->batch_duration_id)
            ->first();

        $batchUpdate = DB::table('batch_students')
            ->where('student_id', '=', $request->id)
            ->where('batch_id', '=', $request->batch_id)
            ->update([
                'payable' => $payableAmount->bd_fee,
                'subscription_start' => Carbon::now()->toDateTimeString(),
                'subscription_end' => Carbon::now()->addDays($subEndDate->bd_duration),
                'bd_id' => $request->batch_duration_id,
            ]);

        if ($Paidmember or $batchUpdate) {
            #Send Message to the user
            $student_info = Student::find($request->id);
            //$msg = 'Welcome to Pure Basic family. Your payment BDT' . $request->taka . '   is successfully submitted.  Please wait for a while for approval.  Now  you can enjoy our Free Courses via Log in into your Account.';
            //SMS OTP only for BD User
            /*if ($student_info->country == 'Bangladesh') {
                $otp = new Otp;
                $otp->sendMessage($student_info->mobile, $msg);
                // return $otp;
            } else {
                $data = ['msg' => $msg, 'name' => $student_info->name];
                //       return view('website.mail.message',['message' => $message, 'name'=>$student_info->name]);
                Mail::send('website.mail.message', $data, function ($mail) use ($student_info) {
                    $mail->from('contact@purebasic.com.bd');
                    $mail->to($student_info->email)->subject('Purebasic Payment Confirmation!');
                });
            }*/

            //session()->flash('success', 'Payment successfully done, Please wait for approval');
            //session()->flash('approve', 'value');
            //   return redirect('/student/profile/' . session()->get('id'));

            $checkAdmission = DB::table('admission')
                ->where('pb_id', $request->id)
                ->where('batch_id', $request->batch_id)
                ->where('sub_id', $request->batch_duration_id)
                ->count('id');

            if ($checkAdmission >= 1) {
                return redirect('/payment_history/' . session()->get('id'));
            } else {
                return view('user.admissionform', compact('student_info'));
            }
        } else {
            session()->flash('error', 'Payment not done, Please try again');

            return redirect('/home');
        }
    }

    public function admissionFormShow()
    {
        return view('user.admissionform');
    }

    public function admissionFormSave(Request $request)
    {

        $admissionData = $request->only(['pb_id', 'address', 'enrolled_batch', 'payment_method', 'transaction_id', 'batch_id', 'sub_id']);


        if (!is_null($request->name)) {
            $admissionData['name'] = $request->name;
            DB::table('students')->where('id', $request->pb_id)->update([
                'name' => $request->name
            ]);
        }
        if (!is_null($request->phone_number)) {
            $admissionData['phone_number'] = $request->phone_number;
            DB::table('students')->where('id', $request->pb_id)->update([
                'mobile' => $request->phone_number
            ]);
        }

        if (!is_null($request->email)) {
            $admissionData['email'] = $request->email;
            DB::table('students')->where('id', $request->pb_id)->update([
                'email' => $request->email
            ]);
        }

        if (!is_null($request->password)) {
            DB::table('students')->where('id', $request->pb_id)->update([
                'password' => StudentPassword::make($request->password)
            ]);
        }

        $admission = DB::table('admission')->insert($admissionData);


        /*$admissionData = DB::table('admission')
            ->insert([
                'pb_id' => $request->pb_id,
                'name' => $request->name,
                'phone_number' => $request->phone_number,
                'email' => $request->email,
                'bmdc' => $request->bmdc,
                'session' => $request->pb_session,
                'college' => $request->college,
                'address' => $request->address,
                'enrolled_batch' => $request->enrolled_batch,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'batch_id' => $request->batch_id,
                'sub_id' => $request->sub_id
            ]);*/

        if ($admissionData) {
            return redirect('/student/profile/' . session()->get('id'));
        }
    }

    public function checkMailView($id)
    {
        $student_info = Student::find($id);
        $taka = 10000;
        $message = 'Welcome to Pure Basic family. Your payment BDT' . $taka . '   is successfully submitted.  Please wait for a while for approval.  Now  you can enjoy our Free Courses via Log in into your Account.';
        $data = ['msg' => $message, 'name' => $student_info->name];
        //       return view('website.mail.message',['message' => $message, 'name'=>$student_info->name]);
        Mail::send('website.mail.message', $data, function ($mail) use ($student_info) {
            $mail->from('contact@purebasic.com.bd');
            $mail->to($student_info->email)->subject('Purebasic Payment Confirmation!');
        });
    }

    public function duePay(Request $request)
    {
        $id = Session::get('id');
        $student = Student::where('id', $id)->first();
        $due = $student->membership->ammount - $student->taka;


        $this->validate($request, [
            'transaction' => ['required', TransactionId::rule()],

        ], [
            'transaction.required' => 'plase enter your transaction',

        ]);
        if ($due == $request->taka) {

            $data = [];
            $data['student_id'] = $request->id;
            $data['batch_id'] = $request->batch_id;
            $data['taka'] = $request->taka;
            $data['mar'] = $request->mar;
            $data['transaction'] = $request->transaction;
            $data['created_at'] = Carbon::now()->toDateTimeString();

            $Paidmember = Job::insertGetId($data);

            if ($Paidmember) {
                session()->flash('success', 'value');
                session()->flash('approve', 'value');
                return redirect('/');
            } else {
                return back();
            }
        } else {
            session()->flash('error');
            return back();
        }
    }


    public function problem(Request $request)
    {

        $data = [];
        $data['student_id'] = Session::get('id');
        $data['problem'] = $request->problem;
        $data['created_at'] = Carbon::now()->toDateTimeString();

        $problem = Problem::insert($data);
        if ($problem) {
            session()->flash('success', 'value');
            return redirect('/');
        } else {
            session()->flash('error', 'value');
            return back();
        }
    }


    public function reaply(Request $request)
    {
        $id = $request->id;
        $data = [];
        $data['student_id'] = Session::get('id');
        $data['problem_id'] = $id;
        $data['reaply'] = $request->reply;
        $reply = Reaply::insert($data);
        if ($reply) {
            return redirect('/');
        } else {
            return back();
        }
    }

    public function view_video($id)
    {

        $userid = Session::get('id');
        $user = Student::where('id', $userid)->first();
        $sheet = LectureSheet::where('id', $id)->where('status', 1)->first();
        $batchsheet = LectureBatch::where('lecture_id', $sheet->id)->where('membershipe_id', $user->batch_id)->first() ?? abort(404);
        $allsheet = LectureSheet::where('id', $batchsheet->lecture_id)->where('status', 1)->first();
        return view('website.view_video', compact('allsheet'));
    }

    //bt modification
    public function resultProfile($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/');
        }


        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/');
        }

        $batchResult = DB::table('modeltest_answers as a')
            ->leftJoin('modeltest_batches as b', 'a.modeltest_id', '=', 'b.modeltest_id')
            ->leftJoin('memberships as m', 'b.membershipe_id', '=', 'm.id')
            ->where('a.student_id', $id)
            ->distinct()
            ->select('b.membershipe_id', 'm.plan')
            ->get();

        //        $quizResult = DB::table('modeltest_answers as a')
        //            ->leftJoin('modeltest_batches as b', 'a.modeltest_id', '=', 'b.modeltest_id')
        //            ->where('a.student_id', $id)
        //            ->where('b.lecture_id', '!=', null)
        //            ->sum('point');

        return view('user.result_profile', compact('batchResult'));
    }




    //bt modification
    public function studentProfile($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/');
        }

        // Enrolled courses (chunks of 3 for the template loop)
        $courses = BatchStudent::where('student_id', $id)
            ->with('course')
            ->latest('updated_at')
            ->get()
            ->chunk(3);

        // ── Lecture progress per active batch ─────────────────────────────
        $lectureAnalytics = [];
        $lectureByBatch = []; // batch_id => watched/total, for the My Courses tab
        // Only courses still running: an expired course has no progress to follow
        $activeBatches = BatchStudent::where('student_id', $id)
            ->where('enroll_status', 1)
            ->where('subscription_end', '>=', date('Y-m-d'))
            ->pluck('batch_id')
            ->unique();

        $chapterAnalytics = [];

        foreach ($activeBatches as $bId) {
            $rootBatch = Batchpackage::where('batch_id', $bId)->value('fild_7');
            $lookupId  = ($rootBatch && $rootBatch !== 'null') ? (int) $rootBatch : $bId;
            $courseTitle = Batchpackage::where('batch_id', $bId)->value('title') ?? 'Course';

            $totalLectures   = LectureBatch::where('membershipe_id', $lookupId)->count();
            $watchedLectures = DB::table('watch_count')
                ->where('user_id', $id)
                ->where('batch_id', $bId)
                ->distinct()
                ->count('lecture_id');

            $progressSummary = DB::table('watch_progress')
                ->where('user_id', $id)
                ->where('batch_id', $bId)
                ->selectRaw('SUM(watched_seconds) as watched, SUM(duration_seconds) as total')
                ->first();

            $totalWatchTime  = (int) ($progressSummary->watched ?? 0);
            $totalDuration   = (int) ($progressSummary->total  ?? 0);

            $timePct = $totalDuration > 0
                ? min(100, round($totalWatchTime / $totalDuration * 100))
                : 0;

            $lectureByBatch[$bId] = [
                'total'   => $totalLectures,
                'watched' => min($watchedLectures, $totalLectures),
            ];

            $lectureAnalytics[] = [
                'title'          => $courseTitle,
                'total'          => $totalLectures,
                'watched'        => min($watchedLectures, $totalLectures),
                'pct'            => $totalLectures > 0
                    ? round(min($watchedLectures, $totalLectures) / $totalLectures * 100)
                    : 0,
                'watch_time'     => $totalWatchTime,
                'total_duration' => $totalDuration,
                'time_pct'       => $timePct,
            ];

            // ── Chapter-level watch time grouped by subject → chapter ─────
            $lectureIds  = LectureBatch::where('membershipe_id', $lookupId)->pluck('lecture_id');
            $allLectures = LectureSheet::whereIn('id', $lectureIds)
                ->where('status', 1)
                ->with('chapter')
                ->get();

            $subjects = [];
            foreach ($allLectures->groupBy('category') as $subjectName => $subjectLectures) {
                $chapters = [];
                foreach ($subjectLectures->groupBy('cp_id') as $chLectures) {
                    $lecIds = $chLectures->pluck('id')->toArray();

                    $rows     = DB::table('watch_progress')
                        ->where('user_id', $id)
                        ->where('batch_id', $bId)
                        ->whereIn('lecture_id', $lecIds)
                        ->get();

                    $chDur = (int) $rows->sum('duration_seconds');
                    $chWat = (int) $rows->sum('watched_seconds');
                    if ($chDur > 0) $chWat = min($chWat, $chDur);

                    $chapters[] = [
                        'chapter'         => optional($chLectures->first()->chapter)->name ?? 'General',
                        'lecture_count'   => $chLectures->count(),
                        'total_duration'  => $chDur,
                        'watched_seconds' => $chWat,
                        'pct'             => $chDur > 0
                            ? min(100, round($chWat / $chDur * 100))
                            : 0,
                    ];
                }
                $subjects[] = [
                    'subject'  => $subjectName ?: 'General',
                    'chapters' => $chapters,
                ];
            }

            $chapterAnalytics[] = [
                'course'   => $courseTitle,
                'subjects' => $subjects,
            ];
        }

        // ── Exam analytics ────────────────────────────────────────────────
        $examResults = Modeltest_answer::where('student_id', $id)
            ->where('action_status', 1)
            ->with('modeltest')
            ->latest('id')
            ->get();

        $attempted       = $examResults->count();
        $totalCorrect    = (int) $examResults->sum('right_answers');
        $totalWrong      = (int) $examResults->sum('wrong_answers');
        $totalUnanswered = (int) $examResults->sum('unanswered_questions');
        $avgScore        = 0;

        // Score = marks as a share of the exam's total marks (the figure the exam saves as
        // "percentage"); right/total questions overcounts, since an MCQ counts each sub-answer.
        // Capped at 100 because some exams have their total marks set too low.
        $scoreOf = function ($r) {
            if ($r->percentage !== null) {
                return round(min(100, (float) $r->percentage), 1);
            }
            $total = $r->modeltest ? (float) $r->modeltest->exam_in_minutes : 0;
            return $total > 0 ? round(min(100, (float) $r->point / $total * 100), 1) : 0;
        };

        if ($attempted > 0) {
            $avgScore = round($examResults->map($scoreOf)->avg(), 1);
        }

        $perExam = $examResults->take(10)->map(function ($r) use ($scoreOf) {
            return [
                'name'  => optional($r->modeltest)->name ?? 'Exam #' . $r->modeltest_id,
                'score' => $scoreOf($r),
            ];
        })->values()->toArray();

        $examAnalytics = compact(
            'attempted',
            'totalCorrect',
            'totalWrong',
            'totalUnanswered',
            'avgScore',
            'perExam'
        );

        // Exam History tab: the latest results, the full list is on /my_exam_history
        $recentExams = Modeltest_answer::resultsOf($id)->limit(10)->get();
        $examSummary = Modeltest_answer::summaryFor($id);
        $examCount = $examSummary['count'];

        $courseGroups = $this->profileCourseGroups($id, $lectureByBatch);
        $payments = \App\Support\StudentPayments::for($id);

        return view('user.student_profile', compact('profile', 'courses', 'lectureAnalytics', 'chapterAnalytics', 'examAnalytics', 'recentExams', 'examCount', 'examSummary', 'courseGroups', 'payments'));
    }

    /**
     * The student's courses for the profile's My Courses tab, as active (running),
     * pending (waiting for approval) and expired (ended or deactivated). A batch the
     * student enrolled in twice is shown once: the row that gives access wins.
     */
    private function profileCourseGroups($studentId, array $lectureByBatch)
    {
        $today = Carbon::today();
        $date = function ($value) {
            return $value && (int) substr($value, 0, 4) > 0 ? Carbon::parse(substr($value, 0, 10)) : null;
        };
        $rank = ['active' => 0, 'pending' => 1, 'expired' => 2];
        $byBatch = [];

        $enrolments = BatchStudent::where('student_id', $studentId)->with('course')->latest('updated_at')->get();
        foreach ($enrolments as $e) {
            if (empty($e->course)) {
                continue; // the batch was deleted
            }
            $status = (int) $e->enroll_status;
            $end = $date($e->subscription_end);
            $start = $date($e->subscription_start) ?: $date($e->enroll_at);
            $daysLeft = $end ? $today->diffInDays($end, false) : null; // negative once ended

            if ($status === 0) {
                $group = 'pending';
            } elseif ($status === 1 && $end && $daysLeft >= 0) {
                $group = 'active';
            } else {
                $group = 'expired';
            }

            $fee = (int) ($e->payable ?: $e->fees);
            $row = [
                'batch_id'  => $e->batch_id,
                'title'     => $e->course->plan,
                'for'       => trim((string) $e->course->graduation),
                'group'     => $group,
                // expired because the access period ended, or because the course was deactivated
                'reason'    => $group !== 'expired' ? null : ($status === 1 ? ($end ? 'ended' : 'no_dates') : 'inactive'),
                'fee'       => $fee,
                'paid'      => (int) $e->paid,
                'due'       => $group === 'pending' ? max(0, $fee - (int) $e->paid) : 0,
                'end'       => $end,
                'days_left' => $daysLeft,
                // share of the access period already used, for the time bar
                'used_pct'  => ($group === 'active' && $start && $end->gt($start))
                    ? (int) round(min(1, max(0, $start->diffInDays($today) / $start->diffInDays($end))) * 100) : null,
                'enrolled'  => $date($e->enroll_at ?: $e->created_at),
                'lectures'  => $lectureByBatch[$e->batch_id] ?? null,
            ];

            $kept = $byBatch[$e->batch_id] ?? null;
            if (!$kept || $rank[$group] < $rank[$kept['group']]
                || ($rank[$group] === $rank[$kept['group']] && ($end ? $end->timestamp : 0) > ($kept['end'] ? $kept['end']->timestamp : 0))) {
                $byBatch[$e->batch_id] = $row;
            }
        }

        $groups = ['active' => [], 'pending' => [], 'expired' => []];
        foreach ($byBatch as $row) {
            $groups[$row['group']][] = $row;
        }
        // Active: soonest to end first. Pending: newest first. Expired: most recently ended first.
        usort($groups['active'], function ($a, $b) { return $a['days_left'] <=> $b['days_left']; });
        usort($groups['pending'], function ($a, $b) {
            return ($b['enrolled'] ? $b['enrolled']->timestamp : 0) <=> ($a['enrolled'] ? $a['enrolled']->timestamp : 0);
        });
        usort($groups['expired'], function ($a, $b) {
            return ($b['end'] ? $b['end']->timestamp : 0) <=> ($a['end'] ? $a['end']->timestamp : 0);
        });

        return $groups;
    }



    public function result()
    {
        return view('website.result');
    }

    public function point()
    {
        $modeltest = Modeltest::where('status', 1)->paginate(10);
        return view('user.exam_point', compact('modeltest'));
    }

    public function point_list($id)
    {
        $modelTestName =  Modeltest::where('id', $id)->value("name");
        $modelTestMarks =  Modeltest::where('id', $id)->value("exam_in_minutes");
        $modeltest = Modeltest_answer::with('students')->where('modeltest_id', $id)->orderBy('point', 'desc')->paginate(1000);

        $userPoint = Modeltest_answer::where('modeltest_id', $id)->where('student_id', Session::get('id'))->value('point');

        $userRank = Modeltest_answer::where('modeltest_id', $id)->where('point', '>', $userPoint)->count();


        return view('user.exam_point_list', compact('modeltest', 'modelTestName', 'modelTestMarks', 'userRank'));
    }


    public function admin_point_list($id)
    {
        $modelTestName =  Modeltest::where('id', $id)->value("name");
        $modelTestMarks =  Modeltest::where('id', $id)->value("exam_in_minutes");
        $modeltest = Modeltest_answer::with('students')->where('modeltest_id', $id)->orderBy('point', 'desc')->paginate(1000);

        $userPoint = 0;

        $userRank = -1;


        return view('user.exam_point_list', compact('modeltest', 'modelTestName', 'modelTestMarks', 'userRank'));
    }


    public function point_list_fcps($id)
    {
        $modelTestName =  Modeltest::where('id', $id)->value("name");
        $modelTestMarks =  Modeltest::where('id', $id)->value("exam_in_minutes");
        $modeltest = Modeltest_answer::with('students')->where('modeltest_id', $id)->orderBy('point', 'desc')->paginate(1000);

        $userPoint = Modeltest_answer::where('modeltest_id', $id)->where('student_id', Session::get('id'))->value('point');

        $userRank = Modeltest_answer::where('modeltest_id', $id)->where('point', '>', $userPoint)->count();

        return view('user.exam_point_list_fcps', compact('modeltest', 'modelTestName', 'modelTestMarks', 'userRank'));
    }


    public function point_list_ms_md_dds($id)
    {
        $modelTestName =  Modeltest::where('id', $id)->value("name");
        $modelTestMarks =  Modeltest::where('id', $id)->value("exam_in_minutes");
        $modeltest = Modeltest_answer::with('students')->where('modeltest_id', $id)->orderBy('point_1', 'desc')->paginate(1000);

        $userPoint = Modeltest_answer::where('modeltest_id', $id)->where('student_id', Session::get('id'))->value('point_1');

        $userRank = Modeltest_answer::where('modeltest_id', $id)->where('point_1', '>', $userPoint)->count();


        return view('user.exam_point_list_ms_md_dds', compact('modeltest', 'modelTestName', 'modelTestMarks', 'userRank'));
    }


    public function point_list_discipline($id)
    {
        $modelTestName =  Modeltest::where('id', $id)->value("name");
        $modelTestMarks =  Modeltest::where('id', $id)->value("exam_in_minutes");


        return view('user.exam_point_list_discipline', compact('id', 'modelTestName', 'modelTestMarks'));
    }



    public function point_list_by_discipline($id, $discipline)
    {


        $modelTestName =  Modeltest::where('id', $id)->value("name");
        $modelTestMarks =  Modeltest::where('id', $id)->value("exam_in_minutes");

        $discipline_modified = str_replace("_", " ", $discipline);

        $privateCandidate = Modeltest_answer::with('students')->where('modeltest_id', $id)->where('discipline', $discipline_modified)->where('candidate_type', "Private")->orderBy('point_1', 'desc')->paginate(1000);


        $governmentCandidate = Modeltest_answer::with('students')->where('modeltest_id', $id)->where('discipline', $discipline_modified)->where('candidate_type', "Government")->orderBy('point_1', 'desc')->paginate(1000);


        $userPoint = Modeltest_answer::where('modeltest_id', $id)->where('student_id', Session::get('id'))->value('point_1');

        $userDiscipline = Modeltest_answer::where('modeltest_id', $id)->where('student_id', Session::get('id'))->value('discipline');

        $candidate = Modeltest_answer::where('modeltest_id', $id)->where('student_id', Session::get('id'))->value('candidate_type');

        if ($userDiscipline == $discipline_modified) {

            if ($candidate == "Private") {

                $userRank = Modeltest_answer::where('modeltest_id', $id)->where('candidate_type', 'Private')->where('discipline', $discipline_modified)->where('point_1', '>', $userPoint)->count();
            } else {
                $userRank = Modeltest_answer::where('modeltest_id', $id)->where('candidate_type', 'Government')->where('discipline', $discipline_modified)->where('point_1', '>', $userPoint)->count();
            }
        } else {

            $userRank = null;
        }

        return view('user.exam_point_list_by_discipline', compact('privateCandidate', 'governmentCandidate', 'modelTestName', 'modelTestMarks', 'discipline_modified', 'candidate', 'userDiscipline', 'userRank'));
    }




    /**
     * The signed-in student's exam results, newest first. Always the signed-in student,
     * whatever id is in the address.
     */
    public function my_exam_history($id = null)
    {
        $studentId = (int) Session::get('id');
        if ((int) $id !== $studentId) {
            return redirect('/my_exam_history/' . $studentId);
        }

        $point = Modeltest_answer::resultsOf($studentId)->paginate(50);
        $examSummary = Modeltest_answer::summaryFor($studentId);

        return view('user.my_exam_history', compact('point', 'studentId', 'examSummary'));
    }

    public function my_quiz_history()
    {

        $point = Modeltest_answer::where('student_id', Session::get('id'))->where('exam_pattern', '=', 'lecture')->orderBy('created_at', 'desc')->paginate(100);


        return view('user.my_quiz_history', compact('point'));
    }


    public function bookmarks()
    {

        return view('user.bookmarks');
    }


    public function watch_history()
    {

        return view('user.watch_history');
    }


    // Free book library (Admin → Books stores them in the visitors table). Text: Admin → CMS → Pages → Books.
    public function books()
    {
        $page = \App\SitePage::contentFor('books');
        $books = Visitor::where('status', 1)->orderByRaw('CAST(sl AS UNSIGNED)')->orderBy('id')->get();

        return view('website.books', compact('page', 'books'));
    }

    // The logged-in student's course notices. Text: Admin → CMS → Pages → Notices.
    public function notices()
    {
        $page = \App\SitePage::contentFor('notices');
        $loggedIn = (bool) Session::get('id');
        $all = collect();
        $read = [];

        if ($loggedIn) {
            $all = DB::table('batch_students as a')
                ->join('notices as b', function ($joinOne) {
                    $joinOne->on('a.batch_id', '=', 'b.batch_id');
                })->where('a.student_id', Session::get('id'))->where('a.enroll_status', 1)->where('a.subscription_end', '>=', NOW())->select('b.id', 'b.batch_name', 'b.name', 'b.notice', 'b.link', 'b.updated_at')->latest('b.updated_at')
                ->get()->unique('id')->values();

            $read = DB::table('notification_history')
                ->where('user_id', Session::get('id'))->pluck('notice_id')->toArray();
        }

        return view('website.notices', compact('page', 'loggedIn', 'all', 'read'));
    }



    public function help()
    {
        // Videos and questions: Admin → Help. Page text: Admin → CMS → Pages → Help & tutorials.
        $page = \App\SitePage::contentFor('help');
        $tutorials = DB::table('help')->where('is_tutorial', 1)->orderBy('serial', 'asc')->get();
        $faqs = DB::table('help')->where('is_tutorial', 0)->orderBy('serial', 'asc')->get()
            ->filter(function ($f) { return trim($f->title) !== '' && strtolower(trim($f->title)) !== 'n/a'; });
        return view('website.help', compact('page', 'tutorials', 'faqs'));
    }



    // All lectures of one chapter (/my/class/{chapter id}). Each lecture opens through a course the student
    // is enrolled in; free lectures through the free tracks. Premium lectures without an enrolment stay locked.
    public function class_info($idd)
    {
        $chapter = Chapter::find($idd);
        $info = LectureSheet::where('cp_id', $idd)->where('status', 1)->orderBy('video_id', 'asc')->orderBy('id', 'asc')->get();
        $access = $this->lectureAccess($info->pluck('id'));

        return view('website.class_info', compact('info', 'idd', 'chapter', 'access'));
    }

    // Chapters of one subject (/my/chapter/{subject id})
    public function chapter($id)
    {
        $subject = Category::find($id) ?? abort(404);
        $chapter = Chapter::where('cat_id', $id)->where('status', 1)->orderBy('serial', 'asc')->orderBy('id', 'asc')->get();
        $counts = LectureSheet::whereIn('cp_id', $chapter->pluck('id'))->where('status', 1)
            ->selectRaw('cp_id, count(*) as total')->groupBy('cp_id')->pluck('total', 'cp_id');

        return view('website.chapter', compact('chapter', 'subject', 'counts'));
    }

    /**
     * For each lecture id: ['batch' => id, 'free' => bool] for the course it can be opened through, or nothing.
     * Courses that copy another (fild_7) share that course's lectures.
     */
    private function lectureAccess($lectureIds)
    {
        $access = [];
        $enrolled = BatchStudent::where('student_id', session()->get('id'))->where('enroll_status', 1)->pluck('batch_id');
        foreach ($enrolled as $batchId) {
            $root = Batchpackage::where('batch_id', $batchId)->value('fild_7');
            $source = (!empty($root) && $root != 'null') ? (int) $root : $batchId;
            foreach (LectureBatch::where('membershipe_id', $source)->whereIn('lecture_id', $lectureIds)->pluck('lecture_id') as $lid) {
                $access[$lid] = $access[$lid] ?? ['batch' => $batchId, 'free' => false];
            }
        }
        // Free lectures not in an enrolled course open through the free tracks (batches 1–3)
        $free = LectureSheet::whereIn('id', $lectureIds)->where('member_type', 'free')->pluck('id');
        foreach (LectureBatch::whereIn('membershipe_id', [1, 2, 3])->whereIn('lecture_id', $free)->get(['lecture_id', 'membershipe_id']) as $row) {
            $access[$row->lecture_id] = $access[$row->lecture_id] ?? ['batch' => $row->membershipe_id, 'free' => true];
        }
        return $access;
    }

    public function adminOtp()
    {

        $adminOtp = Student::where('id', 3074)->value('otp');

        return view('admin.admin_otp', compact('adminOtp'));
    }



    // Text, numbers and map: Admin → CMS → Pages → Contact.
    public function contact()
    {
        $page = \App\SitePage::contentFor('contact');
        if (trim((string) $page['details']['email']) === '') {
            $page['details']['email'] = (string) get_business_setting('site_email');
        }

        return view('website.contact', compact('page'));
    }

    // The contact form. Saved to contactuses and read in Admin → CMS → Messages.
    public function contactSend(Request $request)
    {
        $page = \App\SitePage::contentFor('contact');
        abort_unless($page['form']['_visible'], 404);

        // Hidden field that people never see; bots that fill it get a quiet "thank you".
        if (trim((string) $request->input('website')) !== '') {
            return redirect()->route('contact')->with('contact_sent', $page['form']['success']);
        }

        // Until migration 2026_12_09_000004 runs, `message` holds only 255 characters and `id` has no AUTO_INCREMENT.
        $columns = collect(DB::select('SHOW COLUMNS FROM contactuses'))->keyBy('Field');
        $messageMax = stripos(optional($columns->get('message'))->Type ?? '', 'text') !== false ? 2000 : 255;
        $autoId = stripos(optional($columns->get('id'))->Extra ?? '', 'auto_increment') !== false;

        $data = $request->validate([
            'name'    => 'required|string|max:80',
            'phone'   => 'nullable|required_without:email|string|max:30',
            'email'   => 'nullable|required_without:phone|email|max:120',
            'subject' => 'nullable|string|max:120',
            'message' => 'required|string|min:5|max:' . $messageMax,
        ], [
            'name.required'          => 'Please enter your name.',
            'phone.required_without' => 'Please enter a phone number or an email so we can reply.',
            'email.required_without' => 'Please enter a phone number or an email so we can reply.',
            'email.email'            => 'Please enter a valid email address.',
            'message.required'       => 'Please write your message.',
            'message.min'            => 'Your message is a little short. Please add a few more words.',
            'message.max'            => 'Please keep your message under ' . $messageMax . ' characters.',
        ]);

        $message = new \App\Contactus;
        if (!$autoId) {
            $message->id = (int) DB::table('contactuses')->max('id') + 1;
        }
        $message->name = trim($data['name']);
        // These columns are NOT NULL, so an empty answer is stored as ''
        $message->phone = trim((string) ($data['phone'] ?? ''));
        $message->email = trim((string) ($data['email'] ?? ''));
        $message->subject = trim((string) ($data['subject'] ?? ''));
        $message->message = trim($data['message']);
        $message->status = \App\Contactus::STATUS_NEW;
        $message->save();

        return redirect(route('contact') . '#contact-form')->with('contact_sent', $page['form']['success']);
    }

    public function aboutUs()
    {

        // Text, photo and visible sections are edited in Admin → CMS → Pages (config/site_pages.php).
        $page = \App\SitePage::contentFor('about-us');

        $review = Problem::where('status', 1)->orderBy('id', 'desc')->take(max(1, (int) $page['reviews']['count']))->get();
        $mentors = Mentor::ordered()->get();

        // Live numbers for the "at a glance" card; each is rounded down so the "+" is always true.
        $roundDown = function ($n) {
            if ($n >= 1000) return (int) (floor($n / 100) * 100);
            if ($n >= 100) return (int) (floor($n / 10) * 10);
            return (int) $n;
        };
        $stats = [
            'enrolments' => $roundDown(DB::table('batch_students')->count()),
            'courses'    => $roundDown(DB::table('batchpackages')->count()),
            'mentors'    => $mentors->count() + 1, // + the founder
            'open'       => DB::table('batchpackages')->where('showing_status', 1)->count(),
        ];

        // A real student review that mentions the founder, shown as a quote next to his profile.
        $founderQuote = Problem::where('status', 1)->where('review', 'like', '%biplob%')
            ->get()->sortBy(function ($p) { return mb_strlen($p->review); }) // shortest reads best as a pull quote
            ->first(function ($p) { return !preg_match('/[\x{0980}-\x{09FF}]/u', $p->review); }); // English one
        if ($founderQuote) {
            $text = trim(preg_replace(['/\s*,\s*/', '/\s*\.{2,}\s*/', '/\.(?=[A-Z])/', '/\s+/'], [', ', '… ', '. ', ' '], $founderQuote->review));
            $founderQuote = ['text' => $text, 'name' => \Illuminate\Support\Str::title(mb_strtolower(trim($founderQuote->name)))];
        }

        return view('website.about_us', compact('page', 'review', 'mentors', 'stats', 'founderQuote'));
    }

    public function news()
    {

        $page = \App\SitePage::contentFor('news');
        return view('website.news', compact('page'));
    }

    public function mentors()
    {

        // Mentors: Admin → Mentors. Page text: Admin → CMS → Pages → Mentors. Founder: About us page.
        $page = \App\SitePage::contentFor('mentors');
        $founder = \App\SitePage::contentFor('about-us')['founder'];
        $mentors = Mentor::ordered()->get();

        return view('website.mentors', compact('page', 'founder', 'mentors'));
    }


    public function question_bank()
    {

        $modelTest = QuestionBank::where('status', 1)->orderBy('serial')->orderBy('id')->first();
        if (!$modelTest) {
            Session::flash('error', 'The question bank has no topics yet.');
            return redirect('/home');
        }

        return redirect('/question_bank_topic/' . $modelTest->id);

        //return view('website.question_bank.question_answer', compact('modelTest'));
    }

    public function question_bank_topic($id)
    {


        $userId = Session::get('id');

        $has_enrolled =  BatchStudent::where('student_id', Session::get('id'))->where('batch_id', 87)->where('enroll_status', 1)->where('subscription_end', '>=', NOW())->first();



        $modelTest = QuestionBank::find($id) ?? abort(404);
        if ((int) $modelTest->status !== 1) {
            // hidden by the admin: go to the first topic students can see
            Session::flash('error', 'This topic is not available any more.');
            return redirect('/question_bank');
        }

        if ($has_enrolled) {


            return view('website.question_bank.question_answer', compact('modelTest',));
        }


        return view('website.question_bank.free_question_answer', compact('modelTest'));
    }
}
