<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\AdminAccess;
use App\Support\LoginCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Admin → Students → Login code: the SMS / e-mail code after the password, turned off for
 * everyone, for chosen batches, or for single students (App\Support\LoginCode).
 */
class LoginCodeController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $students = DB::table('students')->where('otp_required', 0)
            ->when($q !== '', function ($w) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $w->where(function ($x) use ($q, $like) {
                    $x->where('name', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('email', 'like', $like)
                        ->orWhere('student_id', $q)->orWhere('id', ctype_digit($q) ? (int) $q : 0);
                });
            })
            ->orderBy('name')->orderBy('id')->select('id', 'student_id', 'name', 'mobile')->paginate(30)->appends(['q' => $q]);

        $offBatches = LoginCode::offBatches();
        $batches = DB::table('memberships')->orderBy('status', 'desc')->orderBy('id', 'desc')->get(['id', 'plan', 'status']);
        $running = DB::table('batch_students')->where('enroll_status', 1)->where('subscription_end', '>=', now()->toDateString())
            ->select('batch_id', DB::raw('COUNT(DISTINCT student_id) AS n'))->groupBy('batch_id')->pluck('n', 'batch_id');

        return view('admin.login_code.index', [
            'enabled' => LoginCode::enabledForAll(),
            'offBatches' => $offBatches,
            'batches' => $batches,
            'running' => $running,
            'students' => $students,
            'q' => $q,
            'canManage' => AdminAccess::can(Auth::user(), 'students.manage'),
        ]);
    }

    public function update(Request $request)
    {
        if ($request->has('enabled')) {
            $on = $request->input('enabled') === '1';
            $before = LoginCode::enabledForAll();
            LoginCode::setEnabledForAll($on);
            ActivityLog::record('student.login_code_' . ($on ? 'on' : 'off'), 'business_settings', null, ['enabled' => $before], ['enabled' => $on]);
            return back()->with('success', $on
                ? 'Login codes are on. Students get a code after their password, except the batches and students listed below.'
                : 'Login codes are off for everyone. Students log in with their password only.');
        }

        $this->validate($request, ['batches' => 'nullable|array', 'batches.*' => 'integer']);
        $known = DB::table('memberships')->pluck('id')->map(function ($id) { return (int) $id; })->all();
        $before = LoginCode::offBatches();
        $after = LoginCode::setOffBatches(array_intersect(array_map('intval', (array) $request->input('batches', [])), $known));
        if ($before === $after) {
            return back()->with('success', 'Nothing changed.');
        }
        ActivityLog::record('student.login_code_batches', 'business_settings', null, ['batches' => $before], ['batches' => $after]);
        return back()->with('success', $after
            ? 'Saved. Students of ' . count($after) . ' ' . str_plural('batch', count($after)) . ' log in without a code while their enrolment is running.'
            : 'Saved. No batch skips the login code.');
    }
}
