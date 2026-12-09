<?php

namespace App\Http\Controllers\Admin;

use App\BatchStudent;
use App\BatchSubscriptionHistory;
use App\Membership;
use App\Otp\Otp;
use App\Paidmember;
use App\Student;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\PaymentService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */

    public function index()
    {
        //       $paidmember = Paidmember:: where('status', 1)->orderByRaw('FIELD(is_approve,0) desc')->orderBy('batch_id','desc')->get();

        // $paidmember = Paidmember:: where('status', 1)->orderBy('batch_id','desc')->get();

        //bt modification
        $showReport = 0;
        $batchData = DB::table('memberships')
            ->select('id', 'plan')
            ->orderBy('plan', 'asc')
            ->get();

        return view('admin.payment.all', compact('batchData', 'showReport'));
    }

    public function PaymentDataLoad(Request $request)
    {

        $batchData = DB::table('memberships')
            ->select('id', 'plan')
            ->orderBy('plan', 'asc')
            ->get();

        $batchId = $request->batch_id;
        $appStatus = $request->app_status;
        $showReport = 1;

        if ($batchId != null)
        {
            $paidmember = DB::table('batch_students as s')
                ->leftJoin('paidmembers as p', 's.id', '=', 'p.reference_id')
                ->leftJoin('memberships as m', 's.batch_id', '=', 'm.id')
                ->leftJoin('batch_duration as bd', 'p.sub_id', '=', 'bd.bd_id')
                ->leftJoin('students as st', 's.student_id', '=', 'st.id')
                ->where('p.status', 1)
                ->where('s.batch_id', $batchId)
                ->select('p.created_at', 'p.id', 'st.name', 'p.student_id', 'st.mobile', 'm.plan', 'bd.bd_duration', 'p.mar', 'p.amount', 'p.transaction', 'p.is_approve', 's.payable', 's.paid', 'st.address')
                ->get();
        }

        if ($appStatus != null)
        {
            $paidmember = DB::table('batch_students as s')
                ->leftJoin('paidmembers as p', 's.id', '=', 'p.reference_id')
                ->leftJoin('memberships as m', 's.batch_id', '=', 'm.id')
                ->leftJoin('batch_duration as bd', 'p.sub_id', '=', 'bd.bd_id')
                ->leftJoin('students as st', 's.student_id', '=', 'st.id')
                ->where('p.status', 1)
                ->where('p.is_approve', $appStatus)
                ->select('p.created_at', 'p.id', 'st.name', 'p.student_id', 'st.mobile', 'm.plan', 'bd.bd_duration', 'p.mar', 'p.amount', 'p.transaction', 'p.is_approve', 's.payable', 's.paid', 'st.address')
                ->get();
        }

        if ($appStatus != null && $batchId != null)
        {
            $paidmember = DB::table('batch_students as s')
                ->leftJoin('paidmembers as p', 's.id', '=', 'p.reference_id')
                ->leftJoin('memberships as m', 's.batch_id', '=', 'm.id')
                ->leftJoin('batch_duration as bd', 'p.sub_id', '=', 'bd.bd_id')
                ->leftJoin('students as st', 's.student_id', '=', 'st.id')
                ->where('p.status', 1)
                ->where('s.batch_id', $batchId)
                ->where('p.is_approve', $appStatus)
                ->select('p.created_at', 'p.id', 'st.name', 'p.student_id', 'st.mobile', 'm.plan', 'bd.bd_duration', 'p.mar', 'p.amount', 'p.transaction', 'p.is_approve', 's.payable', 's.paid', 'st.address')
                ->get();
        }

        if ($appStatus == null && $batchId == null)
        {
            $showReport = 0;
        }

        return view('admin.payment.all', compact('batchData', 'showReport', 'paidmember'));

    }

    public function approval($id, PaymentService $payments)
    {
        try {
            $result = $payments->approve($id);
        } catch (AdminActionException $e) {
            return redirect('admin/payment')->with('error', $e->getMessage());
        }

        $message = 'Payment approved. The amount was added to the enrolment.';
        if (!$result['notified']) {
            $message .= ' The SMS/e-mail to the student could not be sent.';
        }
        return redirect('admin/payment')->with('success', $message);
    }

    public function reject($id, PaymentService $payments)
    {
        try {
            $payments->reject($id);
        } catch (AdminActionException $e) {
            return redirect('admin/payment')->with('error', $e->getMessage());
        }

        return redirect('admin/payment')->with('success', 'Payment rejected.');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function show($id)
    {

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        $item = Paidmember::find($id);
        if (empty($item)) {
            session()->flash('error', 'Payment info not exist');
            return redirect('admin/payment');
        }
        $item->status = 2;
        $item->save();

        session()->flash('success', 'Payment deleted successfully');
        return redirect('admin/payment');
    }
}
