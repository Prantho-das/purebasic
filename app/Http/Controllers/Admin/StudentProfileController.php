<?php

namespace App\Http\Controllers\Admin;

use App\Support\StudentPassword;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One student at a glance: details, enrolments with money, payments, renewals and exam results.
 * Read-only; every action links to the screen that already does it.
 */
class StudentProfileController extends Controller
{
    public function show($studentId)
    {
        $s = DB::table('students')->where('id', $studentId)->first();
        abort_if(!$s, 404);
        $now = Carbon::now();

        $enrolments = DB::table('batch_students as bs')
            ->leftJoin('memberships as m', 'm.id', '=', 'bs.batch_id')
            ->where('bs.student_id', $s->id)
            ->select('bs.id', 'bs.batch_id', 'bs.payable', 'bs.paid', 'bs.enroll_status', 'bs.subscription_start', 'bs.subscription_end',
                'bs.created_at', 'm.plan')
            ->orderBy('bs.id', 'desc')
            ->get()
            ->map(function ($e) use ($now) {
                $end = $e->subscription_end ? Carbon::parse($e->subscription_end) : null;
                $e->due = max(0, round((float) $e->payable - (float) $e->paid, 2));
                if ((int) $e->enroll_status === 0) {
                    $e->state = 'pending';
                } elseif ((int) $e->enroll_status === 2) {
                    $e->state = 'rejected';
                } elseif ($end && $end->gt($now)) {
                    $e->state = $end->lte($now->copy()->addDays(7)) ? 'expiring' : 'active';
                } else {
                    $e->state = 'expired';
                }
                return $e;
            });

        $approved = $enrolments->where('enroll_status', 1);
        $money = [
            'payable' => $approved->sum(function ($e) { return (float) $e->payable; }),
            'paid' => $approved->sum(function ($e) { return (float) $e->paid; }),
            'due' => $approved->sum('due'),
        ];

        $renewals = DB::table('batch_subscription_history as h')
            ->leftJoin('memberships as m', 'm.id', '=', 'h.batch_id')
            ->where('h.student_id', $s->id)
            ->select('h.id', 'h.paid', 'h.payable', 'h.subscription_start', 'h.subscription_end', 'h.created_at', 'm.plan')
            ->orderBy('h.id', 'desc')->limit(50)->get();

        $payments = DB::table('paidmembers as p')
            ->leftJoin('memberships as m', 'm.id', '=', 'p.batch_id')
            ->where('p.student_id', $s->id)
            ->select('p.id', 'p.amount', 'p.mar', 'p.transaction', 'p.is_approve', 'p.status', 'p.created_at', 'm.plan')
            ->orderBy('p.id', 'desc')->limit(50)->get();

        $resultsBase = DB::table('modeltest_answers as a')->where('a.student_id', $s->id)->where('a.status', 1);
        $examStats = (clone $resultsBase)->selectRaw('count(*) as n, count(distinct a.modeltest_id) as exams')->first();
        $results = $resultsBase->join('modeltests as mt', 'mt.id', '=', 'a.modeltest_id')
            ->select('a.id', 'a.modeltest_id', 'a.point', 'a.right_answers', 'a.wrong_answers', 'a.unanswered_questions', 'a.created_at',
                'mt.name as exam_name', 'mt.exam_in_minutes as marks')
            ->orderBy('a.id', 'desc')->limit(10)->get();

        $settlements = DB::getSchemaBuilder()->hasTable('enrolment_settlements')
            ? DB::table('enrolment_settlements')->where('student_id', $s->id)->whereNull('undone_at')->count()
            : 0;

        return view('admin.student_info.student_details', [
            's' => $s,
            'enrolments' => $enrolments,
            'activeCount' => $enrolments->whereIn('state', ['active', 'expiring'])->count(),
            'pendingCount' => $enrolments->where('state', 'pending')->count(),
            'money' => $money,
            'renewals' => $renewals,
            'payments' => $payments,
            'results' => $results,
            'examStats' => $examStats,
            'settlements' => $settlements,
        ]);
    }

    /** Fields an admin may edit, label => column. */
    const FIELDS = [
        'name' => 'Name', 'mobile' => 'Mobile', 'whatsapp_number' => 'WhatsApp', 'email' => 'E-mail',
        'BMDC' => 'BMDC no.', 'medical' => 'Medical college', 'sessionn' => 'Session', 'position' => 'Position',
        'qualification' => 'Qualification', 'levell' => 'Level', 'gender' => 'Gender', 'birth' => 'Date of birth',
        'country' => 'Country', 'address' => 'Address',
    ];

    public function edit($studentId)
    {
        $s = DB::table('students')->where('id', $studentId)->first();
        abort_if(!$s, 404);
        return view('admin.student_profile', ['s' => $s]);
    }

    /**
     * Save profile fields and, optionally, a new password.
     * Students sign in with e-mail or mobile, so a CHANGED mobile or e-mail must not belong to another
     * account (old duplicates are left alone). Passwords are stored as md5 because the student login
     * still checks md5; the password itself is never logged.
     */
    public function update(\Illuminate\Http\Request $request, $studentId)
    {
        $s = DB::table('students')->where('id', $studentId)->first();
        abort_if(!$s, 404);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{6,20}$/'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{6,20}$/'],
            'email' => 'nullable|email|max:255',
            'BMDC' => 'nullable|string|max:255',
            'medical' => 'nullable|string|max:255',
            'sessionn' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:50',
            'qualification' => 'nullable|string|max:255',
            'levell' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female,other',
            'birth' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6|max:100|confirmed',
        ], [
            'mobile.regex' => 'Enter a phone number: digits, spaces, dashes and an optional +.',
            'whatsapp_number.regex' => 'Enter a phone number: digits, spaces, dashes and an optional +.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $taken = function ($column, $value) use ($s) {
            return $value !== null && $value !== '' && $value !== $s->$column
                && DB::table('students')->where($column, $value)->where('id', '!=', $s->id)->where('status', '!=', '0')->exists();
        };
        $errors = [];
        if ($taken('mobile', $data['mobile'])) {
            $errors['mobile'] = 'Another student already signs in with this mobile number.';
        }
        if ($taken('email', $data['email'] ?? null)) {
            $errors['email'] = 'Another student already signs in with this e-mail.';
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        $update = [];
        foreach (array_keys(self::FIELDS) as $col) {
            $v = isset($data[$col]) ? trim((string) $data[$col]) : '';
            $v = $v === '' ? null : $v;
            if ($col === 'name' || $col === 'mobile') {
                $v = (string) $v;
            }
            if ((string) $v !== (string) $s->$col) {
                $update[$col] = $v;
            }
        }
        $passwordChanged = !empty($data['password']);
        if ($passwordChanged) {
            $update['password'] = StudentPassword::make($data['password']);
        }
        if (!$update) {
            return redirect()->route('admin.student', $s->id)->with('success', 'Nothing changed.');
        }
        $update['updated_at'] = Carbon::now();
        DB::table('students')->where('id', $s->id)->update($update);

        $logged = array_diff_key($update, ['password' => 1, 'updated_at' => 1]);
        \App\Services\Admin\ActivityLog::record('student.update', 'students', (int) $s->id,
            array_intersect_key((array) $s, $logged), $logged + ($passwordChanged ? ['password' => '(changed)'] : []));

        $what = array_values(array_intersect_key(self::FIELDS, $logged));
        if ($passwordChanged) {
            $what[] = 'password';
        }
        return redirect()->route('admin.student', $s->id)->with('success', 'Saved: ' . implode(', ', $what) . '.');
    }
}
