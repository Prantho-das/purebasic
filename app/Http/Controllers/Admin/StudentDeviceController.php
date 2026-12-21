<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\AdminAccess;
use App\Support\StudentDevice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** One device per student: the overview of refused and blocked devices, the on/off switch, and the device actions. */
class StudentDeviceController extends Controller
{
    const ACTIONS = ['block', 'unblock', 'allow'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['refused', 'blocked'], true) ? $request->query('tab') : 'refused';
        $since = Carbon::now()->subDays(30);
        $base = DB::table('student_devices as d')->join('students as s', 's.id', '=', 'd.student_id');
        $refused = (clone $base)->where('d.status', StudentDevice::OTHER)->where('d.last_refused_at', '>=', $since);
        $blocked = (clone $base)->where('d.status', StudentDevice::BLOCKED);

        $q = trim((string) $request->query('q'));
        $list = $tab === 'blocked' ? clone $blocked : clone $refused;
        if ($q !== '') {
            $list->where(function ($w) use ($q) {
                $w->where('s.name', 'like', '%' . $q . '%')->orWhere('s.mobile', 'like', '%' . $q . '%')
                  ->orWhere('s.id', ctype_digit($q) ? (int) $q : -1);
            });
        }
        $rows = $list->select('d.*', 's.name as student_name', 's.mobile as student_mobile')
            ->orderBy($tab === 'blocked' ? 'd.updated_at' : 'd.last_refused_at', 'desc')->paginate(50)->appends(['tab' => $tab, 'q' => $q]);

        // The device each listed student is allowed to use now
        $allowed = DB::table('student_devices')->whereIn('student_id', $rows->pluck('student_id')->all())
            ->where('status', StudentDevice::ALLOWED)->get()->keyBy('student_id');

        return view('admin.student_info.devices', [
            'tab' => $tab, 'q' => $q, 'rows' => $rows, 'allowed' => $allowed,
            'counts' => ['refused' => $refused->count(), 'blocked' => $blocked->count(),
                'students' => DB::table('student_devices')->where('status', StudentDevice::ALLOWED)->count()],
            'enabled' => StudentDevice::enabled(),
            'canManage' => AdminAccess::can(Auth::user(), 'students.manage'),
        ]);
    }

    /** Turn the one-device rule on or off for every student. */
    public function setting(Request $request)
    {
        $on = $request->input('enabled') === '1';
        $before = StudentDevice::enabled();
        StudentDevice::setEnabled($on);
        ActivityLog::record('student.one_device_' . ($on ? 'on' : 'off'), 'business_settings', null, ['enabled' => $before], ['enabled' => $on]);
        return back()->with('success', $on
            ? 'One device per student is on. Students can sign in on one device only.'
            : 'One device per student is off. Students can sign in on any device.');
    }

    /** Block, unblock or allow one device of a student. */
    public function action($studentId, $deviceId, $action)
    {
        abort_unless(in_array($action, self::ACTIONS, true), 404);
        $d = DB::table('student_devices')->where('id', $deviceId)->where('student_id', $studentId)->first();
        if (!$d) {
            return back()->with('error', 'This device is no longer listed.');
        }
        StudentDevice::$action($d->id);
        $after = DB::table('student_devices')->where('id', $d->id)->value('status');
        ActivityLog::record('student.device_' . $action, 'student_devices', $d->id,
            ['status' => $d->status, 'student_id' => (int) $studentId, 'device' => $d->label], ['status' => $after]);

        $messages = [
            'block' => 'Device blocked: ' . $d->label . ' can no longer sign in to this account.'
                . ($d->status === StudentDevice::ALLOWED ? ' The student is signed out there and can sign in on another device.' : ''),
            'unblock' => 'Device unblocked. It can sign in again when it is the student’s device or the student has none.',
            'allow' => $d->label . ' is now the student’s device. Any other device is signed out.',
        ];
        return back()->with('success', $messages[$action]);
    }

    /** Free the slot (e.g. a new phone): the next device the student signs in from becomes theirs. */
    public function release($studentId)
    {
        $n = StudentDevice::release($studentId);
        ActivityLog::record('student.device_release', 'students', (int) $studentId, null, ['released' => $n]);
        return back()->with('success', $n
            ? 'Done. The student is signed out and the next device they sign in from becomes their device.'
            : 'The student has no allowed device: the next device they sign in from becomes theirs.');
    }
}
