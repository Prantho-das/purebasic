<?php

namespace App\Http\Controllers\Admin;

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
}
