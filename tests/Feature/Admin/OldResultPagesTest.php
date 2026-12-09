<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Old result, preview and solve-sheet pages now open the redesigned screens. */
class OldResultPagesTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_old_pages_redirect()
    {
        $this->actingAs($this->admin());
        $id = DB::table('modeltests')->insertGetId(['serial' => 0, 'exam_pattern' => 'Regular exam', 'exam_type' => 'Premium', 'name' => 'Zz Old Pages',
            'status' => 1, 'exam_in_minutes' => 50, 'ex_time' => '30', 'solve_shet' => 'null']);

        $this->get('/admin/student/ex/result')->assertRedirect('/admin/student/result');
        $this->get('/admin/exam-wise-result')->assertRedirect('/admin/student/result');
        $this->get('/admin/student/vie/result/' . $id)->assertRedirect('/admin/exam-wise-result/' . $id);
        $this->get('/admin/student/view/result?modeltest_id=' . $id)->assertRedirect('/admin/exam-wise-result/' . $id);
        $this->get('/admin/student/view/result?modeltest_id=99999999')->assertRedirect('/admin/student/result');
        $this->get('/admin/view/' . $id)->assertRedirect('/admin/questions/' . $id);
        $this->get('/admin/solve/' . $id)->assertRedirect('/admin/questions/' . $id);
        $this->get('/admin/view/99999999')->assertNotFound();
        $this->get('/admin/questions/' . $id)->assertOk()->assertSee('Zz Old Pages');
    }
}
