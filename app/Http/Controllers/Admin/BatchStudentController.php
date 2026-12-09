<?php

namespace App\Http\Controllers\Admin;

use App\BatchStudent;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\EnrolmentFilters;
use App\Services\Admin\EnrolmentService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class BatchStudentController extends Controller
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
    /**
     * Enrolment list, filtered by URL (?status=&batch=&age=&q=) so the dashboard can link to
     * exactly the rows it counts. Filters are defined once in EnrolmentFilters.
     */
    public function index(Request $request)
    {
        $filters = EnrolmentFilters::fromInput($request->query());
        if (!isset($filters['status']) && !$request->has('status')) {
            $filters['status'] = 'pending';
        }

        $items = EnrolmentFilters::apply(BatchStudent::query(), $filters)
            ->with(['student:id,name,mobile,email', 'course:id,plan'])
            ->orderBy('batch_students.id', 'desc')
            ->paginate(50)
            ->appends($filters + ['status' => '']);   // keep status= even when empty ("All")

        // Count per status tab, with the other filters kept.
        $others = $filters;
        unset($others['status']);
        $tabs = [];
        foreach (array_merge(['' => 'All'], EnrolmentFilters::STATUSES) as $key => $label) {
            if ($key === 'approved') {
                continue;
            }
            $tabs[$key] = [
                'label' => $key === 'rejected' ? 'Rejected' : ($key === 'expired' ? 'Over' : ($key === 'expiring' ? 'Ending 7 d' : $label)),
                'count' => EnrolmentFilters::apply(DB::table('batch_students'), $others + ($key ? ['status' => $key] : []))->count(),
                'url' => url('/admin/batch_student') . '?' . http_build_query($others + ['status' => $key]),
            ];
        }

        $batchData = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();

        return view('admin.batch_student.index', compact('items', 'filters', 'tabs', 'batchData'));
    }

    /** The old POST filter form: same filters, as a bookmarkable GET list. */
    public function loadData(Request $request)
    {
        $status = ['0' => 'pending', '1' => 'approved', '2' => 'rejected'];
        $q = array_filter([
            'batch' => $request->input('batch_id'),
            'status' => isset($status[(string) $request->input('enroll_id')]) ? $status[(string) $request->input('enroll_id')] : '',
        ]);
        return redirect(url('/admin/batch_student') . '?' . http_build_query($q + ['status' => '']));
    }

    public function enrolledData ($batchId)
    {


        $batchName = DB::table('batchpackages')->where('batch_id',$batchId)->value('title');


            

        $items  = BatchStudent::where('batch_id',$batchId)->where('enroll_status', 1)->orderBy('id', 'desc')->get();



        return view('admin.batch_student.enrolled', compact('items', 'batchId', 'batchName'));

    }

    public function enrolledMobile ($batchId)
    {


        $batchName = DB::table('batchpackages')->where('batch_id',$batchId)->value('title');


            

        $items  = BatchStudent::where('batch_id',$batchId)->where('enroll_status', 1)->orderBy('id', 'desc')->get();



        return view('admin.batch_student.mobile', compact('items', 'batchId', 'batchName'));

    }    
    


    public function enrolledWhatsapp ($batchId)
    {


        $batchName = DB::table('batchpackages')->where('batch_id',$batchId)->value('title');


            

        $items  = BatchStudent::where('batch_id',$batchId)->where('enroll_status', 1)->orderBy('id', 'desc')->get();



        return view('admin.batch_student.whatsapp', compact('items', 'batchId', 'batchName'));

    }
    

    public function approve($id, EnrolmentService $enrolments)
    {
        return $this->changeStatus($enrolments, $id, 'approve');
    }

    public function reject($id, EnrolmentService $enrolments)
    {
        return $this->changeStatus($enrolments, $id, 'reject');
    }

    public function activate($id, EnrolmentService $enrolments)
    {
        return $this->changeStatus($enrolments, $id, 'activate');
    }

    public function deactivate($id, EnrolmentService $enrolments)
    {
        return $this->changeStatus($enrolments, $id, 'deactivate');
    }

    private function changeStatus(EnrolmentService $enrolments, $id, $action)
    {
        try {
            $message = $enrolments->change($id, $action);
        } catch (AdminActionException $e) {
            return redirect($this->listUrl())->with('error', $e->getMessage());
        }

        return redirect($this->listUrl())->with('success', $message);
    }

    /** Back to the filtered enrolment list the action came from; otherwise the plain list. */
    private function listUrl()
    {
        $list = url('/admin/batch_student');
        $previous = url()->previous();
        if ($previous === $list || strpos($previous, $list . '?') === 0) {
            return $previous;
        }
        return 'admin/batch_student';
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
        $item = BatchStudent::find($id);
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
