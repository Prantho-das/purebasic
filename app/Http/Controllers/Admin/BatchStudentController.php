<?php

namespace App\Http\Controllers\Admin;

use App\BatchStudent;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\EnrolmentFilters;
use App\Http\Controllers\Admin\Concerns\ReturnsToList;
use App\Services\Admin\EnrolmentService;
use App\Support\EnrolmentConfirmation;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class BatchStudentController extends Controller
{
    use ReturnsToList;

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

        return view('admin.batch_student.index', compact('items', 'filters', 'tabs', 'batchData')
            + ['canManage' => AdminAccess::can(Auth::user(), 'enrolments.manage')]);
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
        $wasActive = (int) DB::table('batch_students')->where('id', $id)->value('enroll_status') === 1;
        try {
            $message = $enrolments->change($id, $action);
        } catch (AdminActionException $e) {
            return redirect($this->listUrl('admin/batch_student'))->with('error', $e->getMessage());
        }
        // Approving or activating gives access: tell the student (not again if it was active already).
        if (!$wasActive && in_array($action, ['approve', 'activate'], true)) {
            $message .= $this->confirmationNote(EnrolmentConfirmation::send($id));
        }

        return redirect($this->listUrl('admin/batch_student'))->with('success', $message);
    }

    /** Enrol a student by hand: dates, money and transaction ID (?student=ID fills in the student). */
    public function create(Request $request)
    {
        $this->onlyManagers();
        $student = null;
        if (ctype_digit((string) $request->query('student'))) {
            $student = DB::table('students')->where('id', $request->query('student'))->first();
        }

        return view('admin.batch_student.form', [
            'e' => null, 'student' => $student,
            'batches' => $batches = DB::table('memberships')->select('id', 'plan', 'ammount', 'subscription_days')->orderBy('id', 'desc')->get(),
            'durations' => $this->durations($batches),
            'values' => ['start' => date('Y-m-d'), 'end' => null, 'payable' => null, 'due' => 0],
        ]);
    }

    /**
     * What the form needs to work out the end date, by batch id: [[id, days, fee, info, end (fixed end date or null)], ...].
     * A batch without saved durations falls back to its own number of access days (id null).
     */
    private function durations($batches)
    {
        $saved = DB::table('batch_duration')->orderBy('bd_duration')->orderBy('bd_id')->get()->groupBy('bd_batch_id');
        $out = [];
        foreach ($batches as $b) {
            foreach ($saved->get($b->id, []) as $d) {
                $out[$b->id][] = [
                    'id' => (int) $d->bd_id, 'days' => (int) $d->bd_duration, 'fee' => (float) $d->bd_fee, 'info' => trim((string) $d->information),
                    'end' => $d->subscription_end ? substr($d->subscription_end, 0, 10) : null,
                ];
            }
            if (!isset($out[$b->id]) && (int) $b->subscription_days > 0) {
                $out[$b->id][] = ['id' => null, 'days' => (int) $b->subscription_days, 'fee' => null, 'info' => '', 'end' => null];
            }
        }
        return $out;
    }

    public function store(Request $request, EnrolmentService $enrolments)
    {
        $data = $this->details($request, [
            'student' => 'required|max:20',
            'batch_id' => 'required|integer|exists:memberships,id',
            'bd_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('batch_duration', 'bd_id')->where('bd_batch_id', (string) $request->input('batch_id'))],
            'start' => 'required|date_format:Y-m-d|after:1999-12-31|before:2038-01-01',
            'paid_on' => 'nullable|date_format:Y-m-d|after:1999-12-31|before_or_equal:today',
        ]);
        $studentId = $this->findStudent((string) $data['student']);

        try {
            $id = $enrolments->create($studentId, $data);
        } catch (AdminActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $message = 'Student enrolled.';
        if ($request->input('notify') === '1' && (int) $data['enroll_status'] === 1) {
            $message .= $this->confirmationNote(EnrolmentConfirmation::send($id));
        }
        return redirect()->route('admin.student.subscriptions', $studentId)->with('success', $message);
    }

    /** What the admin is told about the confirmation message. */
    private function confirmationNote($sent)
    {
        return $sent ? ' Confirmation message sent to the student.' : ' The confirmation message could not be sent.';
    }

    /** Shared checks of the details form. */
    private function details(Request $request, array $extra = [])
    {
        $data = $request->validate($extra + [
            'start' => 'nullable|date_format:Y-m-d|after:1999-12-31|before:2038-01-01',
            'end' => 'nullable|required_if:enroll_status,1|date_format:Y-m-d|after:1999-12-31|before:2038-01-01',
            'payable' => 'required|numeric|min:0|max:10000000',
            'due' => 'required|numeric|min:0|max:10000000',
            'reference' => 'nullable|string|max:255',
            'enroll_status' => 'required|in:0,1,2',
        ], [
            'end.required_if' => 'An approved enrolment needs an end date.',
            'paid_on.before_or_equal' => 'The payment date cannot be in the future.',
        ], [
            'start' => 'start date', 'end' => 'end date', 'payable' => 'price', 'due' => 'outstanding balance',
            'reference' => 'transaction ID', 'enroll_status' => 'status', 'batch_id' => 'batch', 'bd_id' => 'course duration', 'paid_on' => 'payment date',
        ]) + ['start' => null, 'end' => null, 'reference' => null, 'paid_on' => null];

        if ($data['start'] && $data['end'] && $data['end'] < $data['start']) {
            throw ValidationException::withMessages(['end' => 'The end date is before the start date.']);
        }
        if ((float) $data['due'] > (float) $data['payable']) {
            throw ValidationException::withMessages(['due' => 'The outstanding balance cannot be more than the price.']);
        }
        return $data;
    }

    /** A student from an ID or a full mobile number. */
    private function findStudent($input)
    {
        $input = trim($input);
        $mobile = preg_replace('/^88(?=0)/', '', preg_replace('/\D+/', '', $input));
        $ids = strlen($mobile) >= 10
            ? DB::table('students')->where('mobile', $mobile)->where('status', '!=', '0')->limit(2)->pluck('id')
            : DB::table('students')->where('id', ctype_digit($input) ? $input : 0)->pluck('id');

        if ($ids->count() !== 1) {
            throw ValidationException::withMessages(['student' => $ids->isEmpty()
                ? 'No student found with this ID or mobile number.'
                : 'Several students use this mobile number. Enter the student ID instead.']);
        }
        return $ids->first();
    }

    private function onlyManagers()
    {
        abort_unless(AdminAccess::can(Auth::user(), 'enrolments.manage'), 403);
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

    /** Correct an enrolment's dates, money, transaction ID or status. */
    public function edit($id)
    {
        $this->onlyManagers();
        $item = BatchStudent::with('course:id,plan')->find($id);
        if (!$item) {
            return redirect()->back()->with('error', 'This record no longer exists.');
        }

        return view('admin.batch_student.form', [
            'e' => $item, 'student' => DB::table('students')->where('id', $item->student_id)->first(),
            'batches' => collect(), 'values' => EnrolmentService::formValues($item),
        ]);
    }

    public function update(Request $request, $id, EnrolmentService $enrolments)
    {
        $item = BatchStudent::find($id);
        if (!$item) {
            return redirect('/admin/batch_student')->with('error', 'This record no longer exists.');
        }
        $data = $this->details($request);

        try {
            $enrolments->updateDetails($item->id, $data);
        } catch (AdminActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $message = 'Enrolment details saved.';
        if ($request->input('notify') === '1' && (int) $data['enroll_status'] === 1) {
            $message .= $this->confirmationNote(EnrolmentConfirmation::send($item->id));
        }
        return redirect()->route('admin.student.subscriptions', $item->student_id)->with('success', $message);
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
