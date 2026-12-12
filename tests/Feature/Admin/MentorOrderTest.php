<?php

namespace Tests\Feature\Admin;

use App\Mentor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MentorOrderTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function mentor($name, $serial = null, $updated = '2026-01-01 00:00:00')
    {
        return DB::table('mentors')->insertGetId(['name' => $name, 'designation' => 'Dr', 'image' => '', 'status' => 1,
            'serial' => $serial, 'created_at' => $updated, 'updated_at' => $updated]);
    }

    public function test_numbered_mentors_come_first_then_the_old_order()
    {
        DB::table('mentors')->delete();
        $this->mentor('Old', null, '2026-01-01 00:00:00');
        $this->mentor('Recent', null, '2026-06-01 00:00:00');
        $this->mentor('Second', 2);
        $this->mentor('First', 1);

        $this->assertSame(['First', 'Second', 'Recent', 'Old'], Mentor::ordered()->pluck('name')->all());

        $this->actingAs($this->admin());
        $this->assertSame(['First', 'Second', 'Recent', 'Old'], $this->get('/admin/all/mentors')->assertOk()->viewData('mentors')->pluck('name')->all());
    }

    public function test_save_order_writes_only_the_serial()
    {
        $this->actingAs($this->admin());
        $a = $this->mentor('A', 1);
        $b = $this->mentor('B');

        $this->post('/admin/mentors/order', ['serial' => [$a => '', $b => '1', 999999 => '3']])
            ->assertRedirect('/admin/all/mentors')->assertSessionHas('success');

        $this->assertNull($this->row('mentors', $a)->serial);
        $this->assertSame(1, (int) $this->row('mentors', $b)->serial);
        $this->assertSame('2026-01-01 00:00:00', $this->row('mentors', $b)->updated_at);   // dates untouched
    }

    public function test_bad_numbers_are_refused()
    {
        $this->actingAs($this->admin());
        $a = $this->mentor('A', 4);
        $this->post('/admin/mentors/order', ['serial' => [$a => '0']])->assertSessionHasErrors('serial.' . $a);
        $this->post('/admin/mentors/order', ['serial' => [$a => 'x']])->assertSessionHasErrors('serial.' . $a);
        $this->assertSame(4, (int) $this->row('mentors', $a)->serial);
    }

    public function test_guests_cannot_reorder()
    {
        $a = $this->mentor('A', 4);
        $this->post('/admin/mentors/order', ['serial' => [$a => '1']]);
        $this->assertSame(4, (int) $this->row('mentors', $a)->serial);
    }

    public function test_designation_is_cleaned_rich_text()
    {
        $this->actingAs($this->admin());
        $id = $this->mentor('Rich');
        $long = str_repeat('<p>FCPS Part II, Oral &amp; Maxillofacial Surgery</p>', 8);   // longer than 255
        $this->post('/admin/update/mentor/' . $id, ['name' => 'Rich', 'designation' => '<p><strong>BDS</strong></p><script>alert(1)</script><p onclick="x()">FCPS</p>' . $long])
            ->assertRedirect('/admin/all/mentors');
        $html = $this->row('mentors', $id)->designation;
        $this->assertStringStartsWith('<p><strong>BDS</strong></p><p>FCPS</p>', $html);
        $this->assertNotContains('script', $html);
        $this->assertNotContains('onclick', $html);

        $this->post('/admin/update/mentor/' . $id, ['name' => 'Rich', 'designation' => '<p><br></p>'])->assertSessionHasErrors('designation');
    }

    public function test_admission_forms_list_shows_every_form()
    {
        $this->actingAs($this->admin());
        $before = DB::table('admission')->count();
        DB::table('admission')->insert(['pb_id' => 99999999, 'batch_id' => 0, 'sub_id' => 0, 'name' => 'Gone Student', 'phone_number' => '017',
            'email' => '', 'bmdc' => 'B-4242', 'session' => '', 'college' => '', 'address' => '', 'enrolled_batch' => 0, 'payment_method' => 'bkash', 'transaction_id' => 'TRXQ']);
        $res = $this->get('/admin/admission-forms')->assertOk();
        $this->assertSame($before + 1, $res->viewData('forms')->total());
        $this->get('/admin/admission-forms?q=B-4242')->assertOk()->assertSee('Gone Student')->assertSee('no longer exists');
    }

    public function test_admission_form_shows_its_payment_and_due()
    {
        $this->actingAs($this->admin());
        $student = $this->student(['name' => 'Form Payer']);
        $batch = $this->batch();
        $enrol = $this->enrolment($student, $batch, ['enroll_status' => 1, 'payable' => 5000, 'paid' => 2000]);
        $this->payment($student, $batch, ['amount' => 2000, 'transaction' => 'TRX-FORM-1', 'is_approve' => 1]);
        DB::table('admission')->insert(['pb_id' => $student, 'batch_id' => $batch, 'sub_id' => 0, 'name' => 'Form Payer', 'phone_number' => '017',
            'email' => '', 'bmdc' => '', 'session' => '', 'college' => '', 'address' => '', 'enrolled_batch' => $batch, 'payment_method' => 'bkash', 'transaction_id' => 'TRX-FORM-1']);

        $res = $this->get('/admin/admission-forms?q=TRX-FORM-1&due=owes&pay=approved')->assertOk();
        $this->assertSame(1, $res->viewData('forms')->total());
        $this->assertSame(2000.0, (float) $res->viewData('totals')['approved']);
        $this->assertSame(3000.0, (float) $res->viewData('totals')['due']);
        $res->assertSee(route('admin.dues.show', $enrol));
        $this->assertSame(0, $this->get('/admin/admission-forms?q=TRX-FORM-1&pay=none')->viewData('forms')->total());
    }
}
