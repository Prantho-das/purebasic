<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modeltest_answer;
use App\ModeltestBatch;
use App\Modeltest;
use App\Student;
use App\Paidmember;
use App\Membership;
use App\Batchpackage;
use App\BatchStudent;
use App\LectureBatch;
use App\LectureSheet;
use Carbon\Carbon;
use Session;



class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $stats = new \App\Services\Admin\DashboardStats();
        $showAll = $request->query('batches') === 'all';

        $summary = $stats->summary();
        $weeks = $stats->weekly();
        $batches = $stats->batches($showAll);

        // Login code of the office's test student account (kept on purpose, admin-only).
        $otp = Student::where('id', 3074)->value('otp');

        return view('admin.index', compact('summary', 'weeks', 'batches', 'showAll', 'otp'));
    }


    public function search(Request $request)
    {

        $search = $request->search;
        $paidmember = Paidmember::with('students')
            ->orWhereHas('students' , function($query) use ($search) {
                $query->where('name', 'LIKE', "%$search%")
                    ->orwhere('email', 'LIKE', "%$search%");
            })->where('status', 1)->orderBy('id', 'desc')->get();
        return view('admin.search.all', compact('paidmember'));
    }

    /**
     * Archives a student (status 0) and ends their session. This used to delete the
     * student and all of their payment records; both are now kept.
     */
    public function student_delete($id)
    {
        $student = Student::where('id', $id)->first();
        if (!$student) {
            return back()->with('error', 'This student no longer exists.');
        }

        $before = ['status' => $student->status];
        Student::where('id', $id)->update(['status' => '0', 'api_token' => null]);
        \App\Services\Admin\ActivityLog::record('student.archive', 'students', $student->id, $before, ['status' => '0']);

        return back()->with('success', 'Student archived. Their records are kept.');
    }


    public function student_result()
    {
        $result = Modeltest_answer::where('status', 1)->orderBy('id', 'desc')->get();
        return view('admin.result.all', compact('result'));
    }

    public function student_ex_result()
    {
        $result = Modeltest::where('status', 1)->orderBy('id', 'desc')->get();
        return view('admin.result.exam', compact('result'));
    }

    public function m_view($id)
    {
        $batch = ModeltestBatch::where('modeltest_id', $id)->get();
        $request = Null;
        return view('admin.result.m_view', compact('batch', 'id', 'request'));
    }

    public function res_view(Request $request)
    {
        $batch = ModeltestBatch::where('modeltest_id', $request->modeltest_id)->get();
        $id = $request->modeltest_id;
        return view('admin.result.m_view', compact('batch', 'id', 'request'));
    }

    public function point()
    {
        return view('admin.result.point');
    }

    public function point_lint($id)
    {
        $modeltest = Modeltest_answer:: where('modeltest_id', $id)->orderBy('point', 'desc')->get();
        return view('admin.result.point_list', compact('modeltest'));
    }


    public function view($id)
    {

        $modelTest = Modeltest::find($id) ?? abort(404);
        
        return view('admin.question', compact('modelTest'));


    }


    public function solve($id)
    {

        $modelTest = Modeltest::find($id) ?? abort(404);
        
        return view('admin.question_answer', compact('modelTest'));


    }


    /**
     * Student list: ?status=active|archived|all, ?q= (ID, name, e-mail, mobile), ?with=subscription.
     * Also used by the top-bar search (findStudent) with status "all".
     */
    public function studentsList(Request $request, $defaultStatus = 'active')
    {
        $status = $request->query('status', $defaultStatus);
        if (!in_array($status, ['active', 'archived', 'all'], true)) {
            $status = 'active';
        }
        $q = trim((string) $request->query('q', ''));
        $withSubscription = $request->query('with') === 'subscription';
        $now = now();

        $base = function ($status) use ($q, $withSubscription, $now) {
            $query = Student::query();
            if ($status === 'active') {
                $query->where('status', '!=', '0');
            } elseif ($status === 'archived') {
                $query->where('status', '0');
            }
            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    \App\Services\Admin\EnrolmentFilters::studentSearch($w, $q);
                });
            }
            if ($withSubscription) {
                $query->whereExists(function ($e) use ($now) {
                    $e->from('batch_students')->whereColumn('batch_students.student_id', 'students.id')
                        ->where('enroll_status', 1)->where('subscription_end', '>', $now);
                });
            }
            return $query;
        };

        $items = $base($status)
            ->select('id', 'name', 'email', 'mobile', 'country', 'photo', 'status', 'created_at', 'updated_at')
            ->selectSub(function ($c) use ($now) {
                $c->from('batch_students')->selectRaw('count(*)')->whereColumn('batch_students.student_id', 'students.id')
                    ->where('enroll_status', 1)->where('subscription_end', '>', $now);
            }, 'active_subscriptions')
            ->orderByRaw("status = '0'")
            ->orderBy('updated_at', 'desc')
            ->paginate(50)
            ->appends(array_filter(['status' => $status, 'q' => $q, 'with' => $withSubscription ? 'subscription' : null]));

        $tabs = [];
        foreach (['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'] as $key => $label) {
            $tabs[$key] = [
                'label' => $label,
                'count' => $base($key)->count(),
                'url' => url('/admin/student_info') . '?' . http_build_query(array_filter(['status' => $key, 'q' => $q, 'with' => $withSubscription ? 'subscription' : null])),
            ];
        }

        return view('admin.student_info.all', compact('items', 'tabs', 'status', 'q', 'withSubscription'));
    }

    function mobileList() {
        $items = Student::orderBy('id', 'asc')->pluck('mobile');
        return view('admin.student_info.mobile', compact('items'));
    }
    
    function whatsappList() {
        $items = Student::where('whatsapp_number', '!=', 'null')->orderBy('id', 'asc')->pluck('whatsapp_number');
        return view('admin.student_info.whatsapp', compact('items'));
    }
    
    
    function details($studentId)
    {

        $otpRequired = Student::where('id', $studentId)->value('otp_required');
        return view('admin.student_info.student_details', compact('studentId', 'otpRequired'));
        
    }


    function viewInformation($studentId, $batchId, $enrollId)
    {

        $profile = Student::where('id', $studentId)->first();
        $enrollInfo = BatchStudent::where('id', $enrollId)->value('information');
        $batchInfo = Batchpackage::where('batch_id', $batchId)->value('title');
        
        return view('admin.updateBatchStudentInfo', compact('studentId','batchId', 'enrollId', 'profile', 'enrollInfo', 'batchInfo'));
        
    }



    function updateInformation($studentId, $batchId, $enrollId, Request $request)
    {

        $informationUpdate = DB::table('batch_students')->where('id', $enrollId)->where('student_id', $studentId)->where('batch_id', $batchId)->update(['information' => $request->information]);
 
        
        return redirect('/admin/updateInformation/user/' . $studentId . '/batch/' . $batchId . '/batchSubscription/' . $enrollId);
        
    }



    function profile_admin($id)
    {

        $profile = Student:: where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

        return view('user.student_profile', compact('profile'));
    }    


    function view_profile_admin($id)
    {

        $profile = Student:: where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

        return view('admin.student_profile', compact('profile'));
    }  



    function update_user_profile($id, Request $request)
    {


        $profileUpdate = DB::table('students')->where('id', $id)->update(['name' => $request->name, 'email' => $request->email, 'mobile' => $request->mobile, 'address' => $request->address]);
        
        if ($request->password) {
            DB::table('students')->where('id', $id)->update(['password' => md5($request->password)]);
            
        }
        

        if (empty($profileUpdate)) {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

        return redirect('/admin/updateProfile/user/' . $id);
    }  


    function payment_admin($id) {
        

        $profile = Student:: where('status', 1)->where('id', $id)->first();
        if(empty($profile))
        {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

        $enrolledBatches = BatchStudent::where('student_id',$id)->with('course')->latest('updated_at')->get()->chunk(3);

        return view('admin.payment_history', compact('profile', 'enrolledBatches'));      
        
    }    




    /**
     * Offline payment / manual subscription from the student's payment page.
     *  - Paid (+ days): starts a new subscription period from today for that many days, sets the
     *    enrolment's fee and paid amount for the period and adds a history row (the ledger).
     *  - Days only: moves the end date to today + days.
     *  - Reference only: sets the reference on the enrolment and on its latest history row.
     * Works on the latest enrolment row (older duplicates are left alone), in one transaction.
     */
    function update_subscription($userId, $batchId, Request $request)
    {
        $request->validate([
            'addition' => 'nullable|integer|min:1|max:3650|required_with:paid',
            'fees' => 'nullable|numeric|min:0|max:10000000',
            'paid' => 'nullable|numeric|min:0|max:10000000',
            'reference' => 'nullable|string|max:255',
        ], [
            'addition.required_with' => 'Enter the duration in days for this payment.',
        ]);

        if (!Student::where('id', $userId)->exists() || !Membership::where('id', $batchId)->exists()) {
            return redirect('/admin/payment/user/' . $userId)->with('error', 'Student or batch not found.');
        }

        $adminId = \Illuminate\Support\Facades\Auth::id();

        DB::transaction(function () use ($userId, $batchId, $request, $adminId) {
            $now = Carbon::now();
            $enrolment = BatchStudent::where('student_id', $userId)->where('batch_id', $batchId)
                ->latest('id')->lockForUpdate()->first();
            $before = $enrolment ? $enrolment->only(['fees', 'payable', 'paid', 'subscription_start', 'subscription_end', 'enroll_status', 'reference']) : null;

            if (!is_null($request->paid)) {
                $days = (int) $request->addition;
                $fees = is_null($request->fees) ? ($enrolment ? $enrolment->fees : null) : $request->fees;
                $end = $now->copy()->addDays($days)->toDateTimeString();
                $bdId = DB::table('batch_duration')->where('bd_batch_id', $batchId)
                    ->where('bd_duration', $days)->where('bd_fee', $fees)->value('bd_id');

                $values = [
                    'fees' => $fees, 'payable' => $fees, 'paid' => $request->paid,
                    'subscription_start' => $now->toDateTimeString(), 'subscription_end' => $end,
                    'enroll_status' => 1, 'status' => 1, 'bd_id' => $bdId,
                    'updated_at' => $now->toDateTimeString(), 'updated_by' => $adminId,
                ];
                if ($enrolment) {
                    DB::table('batch_students')->where('id', $enrolment->id)->update($values);
                    $enrolmentId = $enrolment->id;
                } else {
                    $enrolmentId = DB::table('batch_students')->insertGetId($values + [
                        'student_id' => $userId, 'batch_id' => $batchId, 'enroll_at' => $now->toDateTimeString(),
                        'created_at' => $now->toDateTimeString(), 'created_by' => $adminId,
                    ]);
                }

                DB::table('batch_subscription_history')->insert([
                    'student_id' => $userId, 'batch_id' => $batchId, 'reference_id' => $request->reference,
                    'fees' => $fees, 'payable' => $fees, 'paid' => $request->paid,
                    'subscription_start' => $now->toDateTimeString(), 'subscription_end' => $end,
                    'enroll_status' => 1, 'status' => 1,
                    'created_at' => $now->toDateTimeString(), 'updated_at' => $now->toDateTimeString(), 'created_by' => $adminId,
                ]);
            } elseif (!is_null($request->addition) && $enrolment) {
                DB::table('batch_students')->where('id', $enrolment->id)->update([
                    'subscription_end' => $now->copy()->addDays((int) $request->addition)->toDateTimeString(),
                    'enroll_status' => 1, 'status' => 1,
                    'updated_at' => $now->toDateTimeString(), 'updated_by' => $adminId,
                ]);
                $enrolmentId = $enrolment->id;
            }

            if (!is_null($request->reference) && ($enrolment || isset($enrolmentId))) {
                $targetId = isset($enrolmentId) ? $enrolmentId : $enrolment->id;
                DB::table('batch_students')->where('id', $targetId)->update(['reference' => $request->reference]);
                if (is_null($request->paid)) {
                    $latestHistory = DB::table('batch_subscription_history')->where('student_id', $userId)
                        ->where('batch_id', $batchId)->max('id');
                    if ($latestHistory) {
                        DB::table('batch_subscription_history')->where('id', $latestHistory)->update(['reference_id' => $request->reference]);
                    }
                }
            }

            $after = BatchStudent::where('student_id', $userId)->where('batch_id', $batchId)->latest('id')->first();
            \App\Services\Admin\ActivityLog::record('enrolment.manual_subscription', 'batch_students', $after ? $after->id : null, $before,
                $after ? $after->only(['fees', 'payable', 'paid', 'subscription_start', 'subscription_end', 'enroll_status', 'reference']) : null);
        });

        return redirect('/admin/payment/user/' . $userId)->with('success', 'Subscription updated.');
    }

 
 
    function live_class_admin($id) {


        $profile = Student:: where('status', 1)->where('id', $id)->first();
        if(empty($profile))
        {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

         $enrolledBatches = DB::table('batch_students as a')
        ->join('batchpackages as b', function ($joinOne) {
            $joinOne->on('a.batch_id', '=', 'b.batch_id');
        })
        ->where('a.student_id', '=', $id)->where('a.enroll_status', 1)->where('a.subscription_end', '>=', NOW())->select('a.batch_id','a.subscription_end', 'b.title', 'b.fild_9')->latest('a.enroll_at')
        ->get();

        return view('user.live_class_by_user', compact('profile', 'enrolledBatches'));      
        
    }
    

    function lecture_admin($id) {


        $profile = Student:: where('status', 1)->where('id', $id)->first();
        
        if(empty($profile))
        {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }
        
     
         $enrolledBatches = DB::table('batch_students as a')
        ->join('batchpackages as b', function ($joinOne) {
            $joinOne->on('a.batch_id', '=', 'b.batch_id');
        })
        ->where('a.student_id', '=', $id)->where('a.enroll_status', 1)->where('a.subscription_end', '>=', NOW())->select('a.batch_id','a.subscription_end', 'b.title', 'b.fild_5')->latest('a.enroll_at')
        ->get();   



        return view('user.lecture_by_user', compact('profile', 'enrolledBatches'));      
        
    }
    
    

    function discussion_admin($id) {


        $profile = Student:: where('status', 1)->where('id', $id)->first();
        if(empty($profile))
        {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

         $enrolledBatches = DB::table('batch_students as a')
        ->join('batchpackages as b', function ($joinOne) {
            $joinOne->on('a.batch_id', '=', 'b.batch_id');
        })
        ->where('a.student_id', '=', $id)->where('a.enroll_status', 1)->where('a.subscription_end', '>=', NOW())->select('a.batch_id','a.subscription_end', 'b.title', 'b.fild_6')->latest('a.enroll_at')
        ->get();

        return view('user.discussion_by_user', compact('profile', 'enrolledBatches'));      
        
    }


    function exam_admin($id) {

        $profile = Student:: where('status', 1)->where('id', $id)->first();
        if(empty($profile))
        {
            Session::flash('error', 'No user found');
            return redirect('/admin/student_info');
        }

         $enrolledBatches = DB::table('batch_students as a')
        ->join('batchpackages as b', function ($joinOne) {
            $joinOne->on('a.batch_id', '=', 'b.batch_id');
        })
        ->where('a.student_id', '=', $id)->where('a.enroll_status', 1)->where('a.subscription_end', '>=', NOW())->select('a.batch_id','a.subscription_end', 'b.title')->latest('a.enroll_at')
        ->get();

        return view('user.exam_by_user', compact('profile', 'enrolledBatches'));      
        
    }
    
    
    function modeltest_history_admin($id)
    {

        $point = Modeltest_answer:: where('student_id', $id)->where('exam_pattern', '=', 'Regular exam')->orderBy('created_at', 'desc')->paginate(100);
        return view('user.my_exam_history', compact('point'));

    }


    public function enableOtp($id)
    {


        $otpStatusr = DB::table('students')->where('id', $id)->update([
                    'otp_required' => 1,
                    ]);
                    
            return redirect('/admin/student_info/' . $id);

    }
    
    
    public function disableOtp($id)
    {


        $otpStatusr = DB::table('students')->where('id', $id)->update([
                    'otp_required' => 0,
                    ]);
                    
            return redirect('/admin/student_info/' . $id);

    }
    
    
    /**
     * Top-bar student search. An exact student ID goes straight to the profile; otherwise
     * mobile number or name, as a plain substring (LIKE wildcards in the query are escaped).
     */
    public function findStudent(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect('/admin/student_info');
        }
        if (ctype_digit($q) && Student::where('id', $q)->exists()) {
            return redirect('/admin/student_info/' . $q);
        }
        return $this->studentsList($request, 'all');
    }

    public function studentById()
    
    {
        
        return view ('admin.student_by_id');
        
    }
    
    public function studentByMobile()
    
    {
        
        return view ('admin.student_by_mobile');
        
    }


    public function studentByName()
    
    {
        
        return view ('admin.student_by_name');
        
    }



    public function findUserById(Request $request)
    
    {
        $profile = Student:: where('id', $request->id)->first();

        if(empty($profile))
        {
            Session::flash('error', 'No user found');
            return redirect('/admin');
        }
        
        return redirect('/admin/student_info/' . $request->id);

        
    }
    
    
    public function findUserByMobile(Request $request)
    {
        return redirect('/admin/student_info?' . http_build_query(['status' => 'all', 'q' => (string) $request->input('mobile')]));
    }


    public function findUserByName(Request $request)
    {
        return redirect('/admin/student_info?' . http_build_query(['status' => 'all', 'q' => (string) $request->input('name')]));
    }

    public function adminAnalytics(Request $request)
    {
        $batches  = Batchpackage::orderBy('title')->get(['batch_id', 'title']);
        $chapters = DB::table('chapters')->where('status', 1)->orderBy('name')->get(['id', 'name']);
        $exams    = Modeltest::where('status', 1)->orderBy('name')->get(['id', 'name']);

        $batchId   = $request->input('batch_id');
        $subject   = $request->input('subject');
        $chapterId = $request->input('chapter_id');
        $lectureId = $request->input('lecture_id');
        $examId    = $request->input('exam_id');

        $subjects = collect();
        $lectures = collect();
        $rootBatch = null;
        $scopedLectureIds = null;

        if ($batchId) {
            $bp = Batchpackage::where('batch_id', $batchId)->first();
            $rootBatch = ($bp && $bp->fild_7 && $bp->fild_7 !== 'null') ? (int)$bp->fild_7 : (int)$batchId;
            $batchLectureIds = LectureBatch::where('membershipe_id', $rootBatch)->pluck('lecture_id');

            $subjects = LectureSheet::whereIn('id', $batchLectureIds)->where('status', 1)
                ->distinct()->orderBy('category')->pluck('category')->filter()->values();

            $filteredQ = LectureSheet::whereIn('id', $batchLectureIds)->where('status', 1);
            if ($subject)   $filteredQ->where('category', $subject);
            if ($chapterId) $filteredQ->where('cp_id', $chapterId);
            $allFiltered = $filteredQ->get(['id', 'title']);
            $lectures = $allFiltered;

            $scopedLectureIds = $lectureId ? [$lectureId] : $allFiltered->pluck('id')->toArray();

        } elseif ($subject || $chapterId || $lectureId) {
            $filteredQ = LectureSheet::where('status', 1);
            if ($subject)   $filteredQ->where('category', $subject);
            if ($chapterId) $filteredQ->where('cp_id', $chapterId);
            $allFiltered = $filteredQ->get(['id', 'title']);
            $lectures = $allFiltered;
            $scopedLectureIds = $lectureId ? [$lectureId] : $allFiltered->pluck('id')->toArray();
        }

        // Students scope
        if ($batchId) {
            $studentIds = BatchStudent::where('batch_id', $batchId)->where('enroll_status', 1)->pluck('student_id')->toArray();
        } else {
            $studentIds = Student::where('status', 1)->pluck('id')->toArray();
        }

        if (empty($studentIds)) {
            $top10 = [];
            $studentAnalytics = [];
            $overallStats = ['totalStudents' => 0, 'totalWatchTime' => 0, 'avgWatchPct' => 0, 'avgExamScore' => 0, 'totalExamsTaken' => 0];
            return view('admin.analytics.index', compact('batches', 'chapters', 'exams', 'subjects', 'lectures', 'top10', 'studentAnalytics', 'overallStats', 'batchId', 'chapterId', 'lectureId', 'examId', 'subject'));
        }

        // Bulk watch progress
        $wpQuery = DB::table('watch_progress')->whereIn('user_id', $studentIds)
            ->selectRaw('user_id, SUM(watched_seconds) as watched, SUM(duration_seconds) as total');
        if ($batchId)                                  $wpQuery->where('batch_id', $batchId);
        if ($scopedLectureIds !== null && count($scopedLectureIds) > 0) $wpQuery->whereIn('lecture_id', $scopedLectureIds);
        $watchByUser = $wpQuery->groupBy('user_id')->get()->keyBy('user_id');

        // Bulk exam results
        $erQuery = DB::table('modeltest_answers')->whereIn('student_id', $studentIds)
            ->where('action_status', 1)
            ->selectRaw('student_id,
                COUNT(*) as exam_count,
                SUM(right_answers) as total_correct,
                SUM(wrong_answers) as total_wrong,
                SUM(unanswered_questions) as total_unanswered,
                AVG(CASE WHEN total_questions > 0 THEN right_answers * 100.0 / total_questions ELSE 0 END) as avg_score');
        if ($examId) {
            $erQuery->where('modeltest_id', $examId);
        } elseif ($batchId && $rootBatch) {
            $erQuery->join('modeltest_batches as mb', 'modeltest_answers.modeltest_id', '=', 'mb.modeltest_id')
                    ->where('mb.membershipe_id', $rootBatch);
        }
        $examByUser = $erQuery->groupBy('student_id')->get()->keyBy('student_id');

        // Bulk batch names per student
        $batchByStudent = DB::table('batch_students as bs')
            ->join('batchpackages as bp', 'bs.batch_id', '=', 'bp.batch_id')
            ->whereIn('bs.student_id', $studentIds)
            ->where('bs.enroll_status', 1)
            ->select('bs.student_id', 'bp.title as batch_title')
            ->get()
            ->groupBy('student_id');

        // Build per-student analytics
        $students = Student::whereIn('id', $studentIds)->get(['id', 'name', 'mobile', 'email']);

        $studentAnalytics = [];
        foreach ($students as $student) {
            $wp = $watchByUser->get($student->id);
            $er = $examByUser->get($student->id);

            $watchedSec  = (int)($wp->watched ?? 0);
            $totalSec    = (int)($wp->total   ?? 0);
            $watchPct    = $totalSec > 0 ? min(100, round($watchedSec / $totalSec * 100)) : 0;
            $examCount   = (int)($er->exam_count    ?? 0);
            $totalCorrect= (int)($er->total_correct ?? 0);
            $totalWrong  = (int)($er->total_wrong   ?? 0);
            $avgScore    = round((float)($er->avg_score ?? 0), 1);
            $composite   = round($avgScore * 0.6 + $watchPct * 0.4, 1);
            $batchNames  = $batchByStudent->has($student->id)
                ? $batchByStudent->get($student->id)->pluck('batch_title')->implode(', ')
                : '';

            $studentAnalytics[] = [
                'id'              => $student->id,
                'name'            => $student->name,
                'mobile'          => $student->mobile,
                'email'           => $student->email,
                'batches'         => $batchNames,
                'watched_seconds' => $watchedSec,
                'total_seconds'   => $totalSec,
                'watch_pct'       => $watchPct,
                'exam_count'      => $examCount,
                'total_correct'   => $totalCorrect,
                'total_wrong'     => $totalWrong,
                'avg_score'       => $avgScore,
                'composite_score' => $composite,
            ];
        }

        usort($studentAnalytics, fn($a, $b) => $b['composite_score'] <=> $a['composite_score']);

        $top10 = array_slice($studentAnalytics, 0, 10);

        $totalStudents   = count($studentAnalytics);
        $totalWatchTime  = array_sum(array_column($studentAnalytics, 'watched_seconds'));
        $avgWatchPct     = $totalStudents > 0 ? round(array_sum(array_column($studentAnalytics, 'watch_pct')) / $totalStudents, 1) : 0;
        $totalExamsTaken = array_sum(array_column($studentAnalytics, 'exam_count'));
        $withExams       = array_filter($studentAnalytics, fn($s) => $s['exam_count'] > 0);
        $avgExamScore    = count($withExams) > 0 ? round(array_sum(array_column(array_values($withExams), 'avg_score')) / count($withExams), 1) : 0;

        $overallStats = compact('totalStudents', 'totalWatchTime', 'avgWatchPct', 'avgExamScore', 'totalExamsTaken');

        return view('admin.analytics.index', compact(
            'batches', 'chapters', 'exams', 'subjects', 'lectures',
            'top10', 'studentAnalytics', 'overallStats',
            'batchId', 'chapterId', 'lectureId', 'examId', 'subject'
        ));
    }

    public function analyticsSubjects(Request $request)
    {
        $batchId = $request->input('batch_id');
        if (!$batchId) return response()->json([]);

        $bp = Batchpackage::where('batch_id', $batchId)->first();
        $rootBatch = ($bp && $bp->fild_7 && $bp->fild_7 !== 'null') ? (int)$bp->fild_7 : (int)$batchId;
        $lectureIds = LectureBatch::where('membershipe_id', $rootBatch)->pluck('lecture_id');

        $subjects = LectureSheet::whereIn('id', $lectureIds)->where('status', 1)
            ->distinct()->orderBy('category')->pluck('category')->filter()->values();

        return response()->json($subjects);
    }

    public function analyticsLectures(Request $request)
    {
        $batchId   = $request->input('batch_id');
        $subject   = $request->input('subject');
        $chapterId = $request->input('chapter_id');

        $query = LectureSheet::where('status', 1);

        if ($batchId) {
            $bp = Batchpackage::where('batch_id', $batchId)->first();
            $rootBatch = ($bp && $bp->fild_7 && $bp->fild_7 !== 'null') ? (int)$bp->fild_7 : (int)$batchId;
            $lectureIds = LectureBatch::where('membershipe_id', $rootBatch)->pluck('lecture_id');
            $query->whereIn('id', $lectureIds);
        }

        if ($subject)   $query->where('category', $subject);
        if ($chapterId) $query->where('cp_id', $chapterId);

        $lectures = $query->orderBy('title')->get(['id', 'title']);
        return response()->json($lectures);
    }


}
