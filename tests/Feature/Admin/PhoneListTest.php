<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhoneListTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $owes;
    private $never;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        DB::table('batch_students')->delete();
        DB::table('students')->delete();
        $batch = $this->batch();
        $this->owes = $this->student(['name' => 'Owes Phone', 'mobile' => '+8801712-345678', 'whatsapp_number' => '01812345678']);
        $this->enrolment($this->owes, $batch, ['enroll_status' => 1, 'payable' => 3000, 'paid' => 1000]);
        $this->never = $this->student(['name' => 'Never Phone', 'mobile' => '01712345678', 'whatsapp_number' => 'null']);   // same number
        $this->student(['name' => '=Bad Phone', 'mobile' => '109']);
    }

    public function test_lists_every_student_and_each_number_once()
    {
        $res = $this->get('/admin/mobile_info')->assertOk();
        $this->assertSame(3, $res->viewData('items')->total());
        $this->assertSame(['01712345678', '109'], $res->viewData('numbers'));
        $this->assertSame(1, $res->viewData('stats')['check']);

        $this->assertSame(['01712345678'], $this->get('/admin/mobile_info?valid=1')->viewData('numbers'));
        $this->assertSame(['+8801812345678'], $this->get('/admin/mobile_info?number=whatsapp&style=intl')->viewData('numbers'));
    }

    public function test_filters_by_who()
    {
        $this->assertSame(['Owes Phone'], $this->get('/admin/mobile_info?who=due')->viewData('items')->pluck('name')->all());
        $this->assertSame(['Never Phone', '=Bad Phone'], $this->get('/admin/mobile_info?who=never')->viewData('items')->pluck('name')->all());
    }

    public function test_downloads_are_logged_and_safe_for_excel()
    {
        $csv = $this->get('/admin/mobile_info?format=csv')->assertOk()->streamedContent();
        $this->assertContains("'=Bad Phone", $csv);
        $this->assertContains('01712345678,01812345678', $csv);
        $txt = $this->get('/admin/mobile_info?format=txt&who=due')->streamedContent();
        $this->assertSame('01712345678', $txt);
        $this->assertSame(2, DB::table('admin_activity_log')->where('action', 'phone_list.export')->count());
    }

    public function test_old_whatsapp_address_redirects()
    {
        $this->get('/admin/whatsapp_info')->assertRedirect('/admin/mobile_info?number=whatsapp');
    }
}
