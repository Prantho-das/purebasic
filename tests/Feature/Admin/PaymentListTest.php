<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentListTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $batchId;
    private $studentId;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->batchId = $this->batch();
        $this->studentId = $this->student(['name' => 'Payer Fixture']);
    }

    public function test_tabs_split_by_status_and_removed_rows_stay_out_of_all()
    {
        $this->enrolment($this->studentId, $this->batchId);
        $this->payment($this->studentId, $this->batchId, ['is_approve' => 0]);
        $this->payment($this->studentId, $this->batchId, ['is_approve' => 1]);
        $this->payment($this->studentId, $this->batchId, ['is_approve' => 2]);
        $this->payment($this->studentId, $this->batchId, ['is_approve' => 0, 'status' => 2]);

        $total = function ($query) {
            return $this->get('/admin/payment?' . $query)->assertOk()->viewData('items')->total();
        };
        $this->assertSame(1, $total('status=pending'));
        $this->assertSame(1, $total('status=approved'));
        $this->assertSame(1, $total('status=rejected'));
        $this->assertSame(1, $total('status=removed'));
        $this->assertSame(3, $total('status='));
        $this->assertSame(1, $this->get('/admin/payment')->viewData('items')->total());   // default: pending

        $tabs = $this->get('/admin/payment?status=')->viewData('tabs');
        $this->assertSame(1, $tabs['pending']['count']);
        $this->assertSame(3, $tabs['']['count']);
    }

    public function test_payment_without_enrolment_is_listed_and_marked_without_approve()
    {
        $id = $this->payment($this->studentId, $this->batchId);   // no enrolment row

        $html = $this->get('/admin/payment?status=pending')->assertOk()->getContent();
        $this->assertContains('No enrolment', $html);
        $this->assertNotContains(route('payment_approval', $id), $html);
        $this->assertContains(route('payment_reject', $id), $html);
    }

    public function test_search_finds_by_student_and_by_transaction()
    {
        $this->payment($this->studentId, $this->batchId, ['transaction' => 'TRXFINDME1']);
        $other = $this->student(['name' => 'Someone Else']);
        $this->payment($other, $this->batchId, ['transaction' => 'ZZZ']);

        $this->assertSame(1, $this->get('/admin/payment?status=&q=Payer')->viewData('items')->total());
        $this->assertSame(1, $this->get('/admin/payment?status=&q=findme')->viewData('items')->total());
        $this->assertSame(0, $this->get('/admin/payment?status=&q=' . urlencode('%'))->viewData('items')->total());
    }

    public function test_remove_archives_logs_and_returns_to_the_list()
    {
        $id = $this->payment($this->studentId, $this->batchId);
        $from = url('/admin/payment') . '?status=pending&batch=' . $this->batchId;

        $this->from($from)->delete('/admin/payment/' . $id)->assertRedirect($from)->assertSessionHas('success');

        $this->assertSame(2, (int) $this->row('paidmembers', $id)->status);
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'payment.archive')->where('subject_id', $id)->count());
        $this->assertSame(1, $this->get('/admin/payment?status=removed')->viewData('items')->total());
    }

    public function test_old_filter_form_redirects_to_the_list()
    {
        $this->post('/admin/payment/report', ['batch_id' => $this->batchId, 'app_status' => '0'])
            ->assertRedirect('/admin/payment?batch=' . $this->batchId . '&status=pending');
    }

    public function test_layout_confirms_forms_as_well_as_links()
    {
        $js = file_get_contents(public_path('contents/admin/js/admin.js'));
        $this->assertContains("form[data-confirm]", $js);
    }
}
