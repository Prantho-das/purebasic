<?php

namespace Tests\Feature\Admin;

use App\Otp\Otp;
use App\Support\Sms;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Students → Bulk SMS: check who gets it, send in steps, stop, try failed again. */
class BulkSmsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $batchId;

    private function audience()
    {
        $this->batchId = $b = $this->batch(['plan' => 'Zz SMS batch']);
        $run = ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('+30 days'))];
        $a = $this->student(['name' => 'Zz Asha', 'mobile' => '01711000001', 'student_id' => '260001']);
        $this->enrolment($a, $b, $run);
        $twin = $this->student(['name' => 'Zz Twin', 'mobile' => '+8801711000001']);   // same number: one SMS
        $this->enrolment($twin, $b, $run);
        $c = $this->student(['name' => 'Zz Chandra', 'mobile' => '01811000002']);
        $this->enrolment($c, $b, $run);
        $bad = $this->student(['name' => 'Zz No number', 'mobile' => '12345']);
        $this->enrolment($bad, $b, $run);
        $ended = $this->student(['name' => 'Zz Ended', 'mobile' => '01911000003']);
        $this->enrolment($ended, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('-2 days'))]);
        return $b;
    }

    private function form(array $over = [])
    {
        return $over + ['batches' => [$this->batchId], 'who' => 'running', 'numbers' => 'mobile', 'message' => 'Dear {name}, ID {id}: class at 9 pm.'];
    }

    public function test_parts_are_counted_for_english_and_bangla()
    {
        $this->assertSame(1, Sms::parts(str_repeat('a', 160)));
        $this->assertSame(2, Sms::parts(str_repeat('a', 161)));
        $this->assertSame(1, Sms::parts(str_repeat('ক', 70)));
        $this->assertSame(2, Sms::parts(str_repeat('ক', 71)));
    }

    public function test_preview_counts_running_students_once_per_number()
    {
        $this->actingAs($this->admin());
        $this->audience();
        $this->get('/admin/bulk-sms')->assertOk()->assertSee('Zz SMS batch');
        $res = $this->post('/admin/bulk-sms/preview', $this->form())->assertOk();
        $preview = $res->original->getData()['preview'];
        $this->assertSame(2, $preview['count']);
        $this->assertSame(1, $preview['skipped']);
        $this->assertSame('Dear Zz Asha, ID 260001: class at 9 pm.', $preview['sample']);
        $this->assertSame([], app(Otp::class)->sent);   // nothing sent
    }

    public function test_send_in_steps_fills_in_each_student_and_finishes()
    {
        $this->actingAs($this->admin());
        $this->audience();
        $this->post('/admin/bulk-sms', $this->form())->assertRedirect();
        $c = DB::table('sms_campaigns')->orderBy('id', 'desc')->first();
        $this->assertSame(2, (int) $c->total);
        $this->get('/admin/bulk-sms/' . $c->id)->assertOk()->assertSee('Progress');

        $this->postJson('/admin/bulk-sms/' . $c->id . '/next')->assertJson(['sent' => 2, 'failed' => 0, 'total' => 2, 'status' => 'done']);
        $sent = app(Otp::class)->sent;
        $this->assertCount(2, $sent);
        $this->assertSame(['01711000001', 'Dear Zz Asha, ID 260001: class at 9 pm.'], $sent[0]);
        $this->assertSame('01811000002', $sent[1][0]);
        $this->assertSame('done', DB::table('sms_campaigns')->where('id', $c->id)->value('status'));
        // another step sends nothing more
        $this->postJson('/admin/bulk-sms/' . $c->id . '/next')->assertJson(['sent' => 2, 'status' => 'done']);
        $this->assertCount(2, app(Otp::class)->sent);
    }

    public function test_a_stopped_send_sends_nothing_until_resumed_and_failed_ones_can_be_retried()
    {
        $this->actingAs($this->admin());
        $this->audience();
        $this->post('/admin/bulk-sms', $this->form());
        $id = DB::table('sms_campaigns')->orderBy('id', 'desc')->value('id');
        $this->post('/admin/bulk-sms/' . $id . '/stop');
        $this->postJson('/admin/bulk-sms/' . $id . '/next')->assertJson(['status' => 'stopped', 'sent' => 0]);
        $this->assertCount(0, app(Otp::class)->sent);

        $this->app->instance(Otp::class, new class extends Otp {
            public function sendMessage($mobile, $message) { return '{"status":"FAILED","error_message":"Zz gateway says no"}'; }
        });
        $this->post('/admin/bulk-sms/' . $id . '/resume')->assertRedirect(route('admin.bulk-sms.show', $id));
        $this->postJson('/admin/bulk-sms/' . $id . '/next')->assertJson(['failed' => 2, 'status' => 'done']);
        $this->get('/admin/bulk-sms/' . $id)->assertSee('Zz gateway says no')->assertSee('Try failed again');

        $this->app->instance(Otp::class, new \Tests\FakeSms);
        $this->post('/admin/bulk-sms/' . $id . '/resume', ['failed' => 1]);
        $this->postJson('/admin/bulk-sms/' . $id . '/next')->assertJson(['sent' => 2, 'failed' => 0, 'status' => 'done']);
    }

    public function test_nobody_matching_is_an_error_and_a_course_is_required()
    {
        $this->actingAs($this->admin());
        $this->audience();
        $this->post('/admin/bulk-sms', $this->form(['who' => 'pending']))->assertSessionHasErrors('batches');
        $this->post('/admin/bulk-sms/preview', $this->form(['batches' => []]))->assertSessionHasErrors('batches');
    }
}
