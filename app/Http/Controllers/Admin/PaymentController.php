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
use App\Services\Admin\PaymentFilters;
use App\Http\Controllers\Admin\Concerns\ReturnsToList;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    use ReturnsToList;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Manual payment submissions, filtered by URL (?status=&batch=&q=). Starts from the payments,
     * so payments without a matching enrolment are listed too (and marked).
     */
    public function index(Request $request)
    {
        $filters = PaymentFilters::fromInput($request->query());
        if (!isset($filters['status']) && !$request->has('status')) {
            $filters['status'] = 'pending';
        }

        $items = PaymentFilters::rows($filters)->paginate(50)->appends($filters + ['status' => '']);

        $others = $filters;
        unset($others['status']);
        $tabs = [];
        foreach (array_merge(['' => 'All'], PaymentFilters::STATUSES) as $key => $label) {
            $tabs[$key] = [
                'label' => $label,
                'count' => PaymentFilters::query($others + ($key ? ['status' => $key] : []))->count(),
                'url' => url('/admin/payment') . '?' . http_build_query($others + ['status' => $key]),
            ];
        }

        $batchData = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();

        return view('admin.payment.index', compact('items', 'filters', 'tabs', 'batchData'));
    }

    /** The old POST filter form: same filters, as a bookmarkable GET list. */
    public function PaymentDataLoad(Request $request)
    {
        $status = ['0' => 'pending', '1' => 'approved', '2' => 'rejected'];
        $app = (string) $request->input('app_status');
        $q = array_filter([
            'batch' => $request->input('batch_id'),
            'status' => isset($status[$app]) ? $status[$app] : '',
        ]);
        return redirect(url('/admin/payment') . '?' . http_build_query($q + ['status' => '']));
    }

    public function approval($id, PaymentService $payments)
    {
        try {
            $result = $payments->approve($id);
        } catch (AdminActionException $e) {
            return redirect($this->listUrl('admin/payment'))->with('error', $e->getMessage());
        }

        $message = 'Payment approved. The amount was added to the enrolment.';
        if (!$result['notified']) {
            $message .= ' The SMS/e-mail to the student could not be sent.';
        }
        return redirect($this->listUrl('admin/payment'))->with('success', $message);
    }

    public function reject($id, PaymentService $payments)
    {
        try {
            $payments->reject($id);
        } catch (AdminActionException $e) {
            return redirect($this->listUrl('admin/payment'))->with('error', $e->getMessage());
        }

        return redirect($this->listUrl('admin/payment'))->with('success', 'Payment rejected.');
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

    /** "Remove": archives the payment (status 2, logged); nothing is deleted. */
    public function destroy($id, PaymentService $payments)
    {
        try {
            $payments->archive($id);
        } catch (AdminActionException $e) {
            return redirect($this->listUrl('admin/payment'))->with('error', $e->getMessage());
        }

        return redirect($this->listUrl('admin/payment'))->with('success', 'Payment removed. It is kept under "Removed".');
    }
}
