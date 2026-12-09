<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Support\Facades\DB;

/** Minimal rows for admin tests (test database only; every test rolls back). */
trait AdminFixtures
{
    protected function admin()
    {
        $user = new User(['name' => 'Test admin', 'email' => 'admin@example.test']);
        $user->id = 990001;
        return $user;
    }

    protected function student(array $over = [])
    {
        // Not 'Bangladesh': approval notices then go by e-mail (array mail driver), never real SMS.
        return DB::table('students')->insertGetId($over + [
            'name' => 'Fixture student', 'email' => 'student@example.test', 'mobile' => '0170000000',
            'country' => 'Testland', 'status' => '1', 'api_token' => 'tok' . uniqid(),
        ]);
    }

    protected function batch(array $over = [])
    {
        return DB::table('memberships')->insertGetId($over + [
            'plan' => 'Fixture batch', 'subscription_days' => '30', 'batch_id' => 0, 'status' => 1,
        ]);
    }

    protected function enrolment($studentId, $batchId, array $over = [])
    {
        return DB::table('batch_students')->insertGetId($over + [
            'student_id' => $studentId, 'batch_id' => $batchId, 'fees' => 3000, 'payable' => 3000,
            'paid' => 0, 'enroll_status' => 0, 'status' => 1, 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function payment($studentId, $batchId, array $over = [])
    {
        return DB::table('paidmembers')->insertGetId($over + [
            'student_id' => $studentId, 'batch_id' => $batchId, 'amount' => 500,
            'transaction' => 'TRX-TEST', 'is_approve' => 0, 'status' => 1, 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function row($table, $id)
    {
        return DB::table($table)->where('id', $id)->first();
    }
}
