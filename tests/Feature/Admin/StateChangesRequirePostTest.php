<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Actions that change or delete data must not run from a plain link (GET): a page on
 * another site could otherwise trigger them in a signed-in admin's browser.
 */
class StateChangesRequirePostTest extends TestCase
{
    use DatabaseTransactions;

    const POST_ONLY = [
        'admin/enable/otpRequired/1', 'admin/disable/otpRequired/1', 'admin/student-delete/1',
        'admin/delete/lecture-sheet/1', 'admin/delete/news/1', 'admin/delete/photos/1', 'admin/delete/book/1',
        'admin/delete/notice/1', 'admin/delete/question_bank_topic/1', 'admin/delete/question_bank_questions/1',
        'admin/delete/questions/1', 'admin/delete/modeltest/1', 'admin/delete/subject/1',
        'admin/paid/member/approve/1', 'admin/paid/member/delete/1',
        'admin/enroll/approve/1', 'admin/enroll/reject/1', 'admin/enroll/deactivate/1', 'admin/enroll/activate/1',
        'admin/payment/approval/1', 'admin/payment/reject/1', 'admin/due/member/approve/1', 'admin/due/member/delete/1',
        'admin/addmition/batch/delete/1', 'admin/student/approve/1', 'admin/student/pending/1', 'admin/delete/user/1',
        'admin/batchPackage/delete/1', 'admin/banner/delete/1', 'admin/chapter/delete/1', 'updateBulkStudentID',
    ];

    public function test_state_changing_admin_routes_refuse_get()
    {
        $admin = new User(['name' => 'Test admin', 'email' => 'admin@example.test']);
        $admin->id = 990001;

        $failures = [];
        foreach (self::POST_ONLY as $uri) {
            $status = $this->actingAs($admin)->get('/' . $uri)->getStatusCode();
            if ($status !== 405) {
                $failures[] = "GET /$uri -> $status";
            }
        }

        $this->assertEmpty($failures, implode("\n", $failures));
    }

    public function test_a_converted_action_still_works_as_post()
    {
        $admin = new User(['name' => 'Test admin', 'email' => 'admin@example.test']);
        $admin->id = 990001;
        $studentId = \DB::table('students')->insertGetId(['name' => 'Fixture student', 'otp_required' => 1]);

        $this->actingAs($admin)->post('/admin/disable/otpRequired/' . $studentId)
            ->assertRedirect('/admin/student_info/' . $studentId);

        $this->assertSame(0, (int) \DB::table('students')->where('id', $studentId)->value('otp_required'));
    }

    public function test_admin_layout_sends_marked_links_as_post_with_csrf()
    {
        // The layout loads admin.js, which turns data-post links into POST forms with the CSRF token.
        $layout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $this->assertContains("contents/admin/js/admin.js", $layout);
        $this->assertContains('name="csrf-token"', $layout);
        $js = file_get_contents(public_path('contents/admin/js/admin.js'));
        $this->assertContains("a[data-post]", $js);
        $this->assertContains("_token", $js);
        $this->assertContains("form.method = 'POST'", $js);
    }
}
