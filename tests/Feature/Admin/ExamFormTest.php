<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Exams: add/edit form, validation, batch links changed one by one, old values kept. */
class ExamFormTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function exam(array $over = [])
    {
        return DB::table('modeltests')->insertGetId($over + ['serial' => 0, 'exam_pattern' => 'Regular Exam', 'exam_type' => '0', 'name' => 'Zz Exam',
            'status' => 1, 'exam_in_minutes' => 50, 'ex_time' => '00', 'solve_shet' => 'null', 'created_at' => '2021-05-05 05:05:05']);
    }

    private function input(array $over = [])
    {
        return $over + ['name' => 'Zz Exam', 'exam_pattern' => 'Regular exam', 'exam_type' => 'Premium', 'exam_in_minutes' => '100', 'ex_time' => '60'];
    }

    public function test_forms_render_and_view_goes_to_edit()
    {
        $this->get('/admin/add/model')->assertOk()->assertSee('Add exam')->assertDontSee('is-invalid');
        $id = $this->exam();
        $html = $this->get('/admin/edit/modeltest/' . $id)->assertOk()->getContent();
        $this->assertRegExp('#<option value="Regular Exam"\s+selected\s*>Regular exam</option>#', $html);
        $this->assertContains('Not set (enrolled students)', $html);
        $this->get('/admin/view/modeltest/' . $id)->assertRedirect('/admin/edit/modeltest/' . $id);
    }

    public function test_add_exam()
    {
        $b = $this->batch();
        $this->post('/admin/upload/model', $this->input(['name' => 'Zz Added Exam', 'batch' => [$b], 'solve_shet' => '']))->assertSessionHasNoErrors();
        $row = DB::table('modeltests')->where('name', 'Zz Added Exam')->first();
        $this->assertSame('null', $row->solve_shet);
        $this->assertSame('60', $row->ex_time);
        $link = DB::table('modeltest_batches')->where('modeltest_id', $row->id)->first();
        $this->assertSame($b, (int) $link->membershipe_id);
        $this->assertNull($link->lecture_id);   // the old form stored 0, which hid the exam from the batch's exam list
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'exam.create')->where('subject_id', $row->id)->exists());

        $this->post('/admin/upload/model', ['name' => ''])->assertSessionHasErrors(['name', 'exam_pattern', 'exam_type', 'exam_in_minutes', 'ex_time', 'batch']);
    }

    public function test_edit_keeps_old_values_and_changes_only_changed_links()
    {
        $keep = $this->batch();
        $drop = $this->batch();
        $add = $this->batch();
        $lecture = $this->batch();
        $id = $this->exam();
        DB::table('modeltest_batches')->insert([
            ['modeltest_id' => $id, 'membershipe_id' => $keep, 'lecture_id' => 0],
            ['modeltest_id' => $id, 'membershipe_id' => $drop, 'lecture_id' => null],
            ['modeltest_id' => $id, 'membershipe_id' => $lecture, 'lecture_id' => 77],
        ]);

        $this->post('/admin/update/modeltest', ['id' => $id, 'name' => 'Zz Renamed Exam', 'exam_pattern' => 'Regular Exam', 'exam_type' => '0',
            'exam_in_minutes' => '50', 'ex_time' => '00', 'batch' => [$keep, $add]])
            ->assertRedirect('/admin/edit/modeltest/' . $id)->assertSessionHasNoErrors();

        $row = DB::table('modeltests')->where('id', $id)->first();
        $this->assertSame('Zz Renamed Exam', $row->name);
        $this->assertSame('0', $row->exam_type);
        $this->assertSame('00', $row->ex_time);
        $this->assertSame('2021-05-05 05:05:05', $row->created_at);
        $links = DB::table('modeltest_batches')->where('modeltest_id', $id)->get()->keyBy('membershipe_id');
        $this->assertNull($links[$keep]->lecture_id);      // 0 fixed to none
        $this->assertFalse(isset($links[$drop]));
        $this->assertTrue(isset($links[$add]));
        $this->assertSame(77, (int) $links[$lecture]->lecture_id);   // lecture link untouched

        $this->post('/admin/update/modeltest', ['id' => $id, 'name' => 'Zz', 'exam_pattern' => 'Regular Exam', 'exam_type' => '0', 'exam_in_minutes' => '50', 'ex_time' => '00'])
            ->assertSessionHasErrors('batch');
        $this->assertSame(3, DB::table('modeltest_batches')->where('modeltest_id', $id)->count());
    }
}
