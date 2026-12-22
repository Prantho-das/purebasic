<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Students, enrolments, payments, dues and admission forms list the newest first. */
class AdminListOrderTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function assertNewerFirst($url, $newer, $older)
    {
        $html = $this->get($url)->assertOk()->getContent();
        $a = strpos($html, $newer);
        $b = strpos($html, $older);
        $this->assertNotFalse($a, "$newer missing on $url");
        $this->assertNotFalse($b, "$older missing on $url");
        $this->assertLessThan($b, $a, "$url should list $newer before $older");
    }

    public function test_students_newest_registered_first_even_if_an_older_one_was_edited()
    {
        $old = $this->student(['name' => 'Zz Order Old']);
        $new = $this->student(['name' => 'Zz Order New']);
        DB::table('students')->where('id', $old)->update(['updated_at' => now()->addHour()]);
        $this->assertNewerFirst('/admin/student_info?q=Zz+Order', 'Zz Order New', 'Zz Order Old');
    }

    public function test_enrolments_payments_and_dues_newest_first()
    {
        $b = $this->batch(['plan' => 'Zz Order batch']);
        $old = $this->student(['name' => 'Zz Order Old']);
        $new = $this->student(['name' => 'Zz Order New']);
        $this->enrolment($old, $b, ['enroll_status' => 1, 'payable' => 1000, 'paid' => 0]);
        $this->enrolment($new, $b, ['enroll_status' => 1, 'payable' => 1000, 'paid' => 0]);
        $this->payment($old, $b, ['transaction' => 'ZzOrdOld111']);
        $this->payment($new, $b, ['transaction' => 'ZzOrdNew222']);

        $this->assertNewerFirst('/admin/batch_student?status=&batch=' . $b, 'Zz Order New', 'Zz Order Old');
        $this->assertNewerFirst('/admin/payment?status=&batch=' . $b, 'ZzOrdNew222', 'ZzOrdOld111');
        $this->assertNewerFirst('/admin/dues?batch=' . $b, 'Zz Order New', 'Zz Order Old');
        $this->assertNewerFirst('/admin/dues?sort=oldest&batch=' . $b, 'Zz Order Old', 'Zz Order New');
    }

    public function test_admission_forms_newest_first()
    {
        foreach (['Zz Form Old', 'Zz Form New'] as $name) {
            DB::table('admission')->insert(['pb_id' => 0, 'batch_id' => 0, 'sub_id' => 0, 'name' => $name, 'phone_number' => '017',
                'email' => '', 'bmdc' => '', 'transaction_id' => '', 'college' => '']);
        }
        $this->assertNewerFirst('/admin/admission-forms?q=Zz+Form', 'Zz Form New', 'Zz Form Old');
    }
}
