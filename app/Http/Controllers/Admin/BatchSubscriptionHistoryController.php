<?php

namespace App\Http\Controllers\Admin;

use App\BatchStudent;
use App\BatchSubscriptionHistory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class BatchSubscriptionHistoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $showReport = 0;

        $batchData = DB::table('memberships')
            ->select('id', 'plan')
            ->orderBy('id', 'desc')
            ->get();

       // $items  = BatchStudent::where('status',1)->orderByRaw('FIELD(enroll_status,0) desc')->orderBy('id', 'desc')->get();
        $years = $this->years();
        return view('admin.batch_subscription.all_ajax', compact('batchData', 'showReport', 'years'));
    }


    public function loadData (Request $request)
    {
        $batchId = $request->batch_id;
        $day = $request->day;
        $month = $request->month;
        $year = $request->year;
        

        $batchData = DB::table('memberships')
            ->select('id', 'plan')
            ->orderBy('id', 'desc')
            ->get();




        if ($year != null)
        {
            $items  = BatchSubscriptionHistory::whereYear('created_at',$year)->orderBy('id', 'desc')->get();
            
            if ($batchId != null) {
                $items  = BatchSubscriptionHistory::where('batch_id', $batchId)->whereYear('created_at',$year)->orderBy('id', 'desc')->get();
                
                
            }
            
            $dateInfo = $year;
            $totalEnrolled = $items->count();
            $totalPayment = $items->sum('paid');
        }

        if ($year != null and $month != null)
        {
            $items  = BatchSubscriptionHistory::whereYear('created_at',$year)->whereMonth('created_at',$month)->orderBy('id', 'desc')->get();
            
            if ($batchId != null) {
                $items  = BatchSubscriptionHistory::where('batch_id', $batchId)->whereYear('created_at',$year)->whereMonth('created_at',$month)->orderBy('id', 'desc')->get();
                
                
            }
            
            $monthName = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            
            $dateInfo = $monthName[$month - 1] . ', ' . $dateInfo;
            $totalEnrolled = $items->count();
            $totalPayment = $items->sum('paid');


        }

        if ($day != null)
        {
            $items  = BatchSubscriptionHistory::whereDay('created_at',$day)->whereMonth('created_at',$month)->whereYear('created_at',$year)->orderBy('id', 'desc')->get();
            
            if ($batchId != null) {
                $items  = BatchSubscriptionHistory::where('batch_id', $batchId)->whereDay('created_at',$day)->whereMonth('created_at',$month)->whereYear('created_at',$year)->orderBy('id', 'desc')->get();
                
                
            }
            
            $dateInfo = $day . ' ' . $dateInfo; 
            $totalEnrolled = $items->count();
            $totalPayment = $items->sum('paid');

            

            
        }        
        




        // Discounts given on these payments, and the enrolment each payment's discount would go on.
        $items = $items ?? collect();
        $discounts = \App\Services\Admin\SettlementService::discountsForRenewals($items->pluck('id')->all());
        $totalDiscount = array_sum($discounts);
        $enrolments = $this->enrolmentsFor($items);

        $years = $this->years();
        return view('admin.batch_subscription.all_ajax', compact('items', 'batchData', 'dateInfo', 'totalEnrolled', 'totalPayment', 'discounts', 'totalDiscount', 'enrolments', 'years'));
    }

    /**
     * Every year that has renewal payments, newest first, plus this year. The list used to start
     * at 2023, so payments from 2021 and 2022 could not be opened.
     */
    private function years()
    {
        $years = DB::table('batch_subscription_history')->whereNotNull('created_at')
            ->selectRaw('DISTINCT YEAR(created_at) AS y')->pluck('y')->map(function ($y) { return (int) $y; })->all();
        $years[] = (int) date('Y');
        $years = array_unique(array_filter($years));
        rsort($years);
        return $years;
    }

    /**
     * For each "student_id-batch_id" in the rows: the newest approved enrolment, with its due.
     * A discount lowers that enrolment's payable, so it is only offered while something is due.
     */
    private function enrolmentsFor($items)
    {
        $pairs = $items->filter(function ($i) { return $i->batch_id; });
        if ($pairs->isEmpty()) {
            return [];
        }
        $rows = DB::table('batch_students')
            ->whereIn('student_id', $pairs->pluck('student_id')->unique()->all())
            ->whereIn('batch_id', $pairs->pluck('batch_id')->unique()->all())
            ->where('enroll_status', 1)
            ->orderBy('id', 'desc')
            ->get(['id', 'student_id', 'batch_id', 'payable', 'paid']);
        $out = [];
        foreach ($rows as $r) {
            $key = $r->student_id . '-' . $r->batch_id;
            if (!isset($out[$key])) {
                $out[$key] = ['id' => $r->id, 'due' => round((float) $r->payable - (float) $r->paid, 2)];
            }
        }
        return $out;

    }
    
    
    
    
    public function enrolledData ($batchId)
    {


        $batchName = DB::table('batchpackages')->where('batch_id',$batchId)->value('title');


            

        $items  = BatchStudent::where('batch_id',$batchId)->where('enroll_status', 1)->orderBy('id', 'desc')->get();



        return view('admin.batch_subscription.enrolled', compact('items', 'batchId', 'batchName'));

    }
    
    
    

    public function approve($id)
    {
        $item = BatchStudent::find($id);
        if(empty($item))
        {
            session()->flash('error', 'Enrollment information not exist');
            return redirect('admin/batch_student');
        }

        $item->enroll_status=1;
        $item->save();

        session()->flash('error', 'Successfully approved');
        return redirect('admin/batch_student');
    }

    public function reject($id)
    {
        $item = BatchStudent::find($id);
        if(empty($item))
        {
            session()->flash('error', 'Enrollment information not exist');
            return redirect('admin/batch_student');
        }

        $item->enroll_status=2;
        $item->save();

        session()->flash('error', 'Successfully Rejected');
        return redirect('admin/batch_student');
    }


    public function activate($id)
    {
        $item = BatchStudent::find($id);
        if(empty($item))
        {
            session()->flash('error', 'Enrollment information not exist');
            return redirect('admin/batch_student');
        }

        $item->enroll_status=1;
        $item->save();

        session()->flash('error', 'Successfully Activated');
        return redirect('admin/batch_student');
    }

    public function deactivate($id)
    {
        $item = BatchStudent::find($id);
        if(empty($item))
        {
            session()->flash('error', 'Enrollment information not exist');
            return redirect('admin/batch_student');
        }

        $item->enroll_status=2;
        $item->save();

        session()->flash('error', 'Successfully deactivated');
        return redirect('admin/batch_student');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    /** Enrolment money and dates are edited on the student's page (Update subscription). */
    public function edit($id)
    {
        $item = BatchSubscriptionHistory::find($id);
        if (!$item) {
            return redirect()->back()->with('error', 'This record no longer exists.');
        }
        return redirect('/admin/student_info/' . $item->student_id);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
