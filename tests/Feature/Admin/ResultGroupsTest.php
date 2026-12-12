<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResultGroupsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $exam;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        DB::table('modeltest_answers')->delete();
        $this->exam = DB::table('modeltests')->insertGetId(['name' => 'Residency mock', 'exam_in_minutes' => 20, 'status' => 1]);
        $rows = [
            ['Orthodontics', 'Private', 12, 3],
            ['Orthodontics', 'Private', 15, 2],
            ['Orthodontics', 'Government', 10, 5],
            ['Periodontology', 'Private', 8, 1],
            [null, null, 5, null],
        ];
        foreach ($rows as $i => $r) {
            DB::table('modeltest_answers')->insert(['student_id' => $this->student(), 'modeltest_id' => $this->exam, 'discipline' => $r[0],
                'candidate_type' => $r[1], 'point' => $r[2], 'point_1' => $r[3], 'status' => 1, 'created_at' => '2026-01-0' . ($i + 1) . ' 10:00:00']);
        }
    }

    public function test_grouped_by_discipline_adds_up_to_every_attempt()
    {
        $res = $this->get('/admin/student/result?view=grouped&by=discipline')->assertOk();
        $groups = collect($res->viewData('groups')->items())->keyBy('glabel');
        $this->assertSame(5, (int) $groups->sum('attempts'));
        $this->assertSame(5, $res->viewData('total'));
        $this->assertSame(3, (int) $groups['Orthodontics']->attempts);
        $this->assertSame(1, (int) $groups['Not given']->attempts);
        $this->assertEquals(75.0, round($groups['Orthodontics']->best_pct, 1));   // best 15 of 20 marks
    }

    public function test_group_opens_its_attempts()
    {
        $this->assertSame(3, $this->get('/admin/student/result?discipline=Orthodontics')->viewData('results')->total());
        $this->assertSame(1, $this->get('/admin/student/result?discipline=none')->viewData('results')->total());
        $this->assertSame(1, $this->get('/admin/student/result?discipline=Orthodontics&candidate=Government')->viewData('results')->total());
        foreach (['exam', 'candidate', 'pattern', 'batch'] as $by) {
            $this->get('/admin/student/result?view=grouped&by=' . $by)->assertOk();
        }
    }

    public function test_exam_ranked_by_discipline_mark_within_a_group()
    {
        // Whole exam: by score. Orthodontics: by the discipline mark (point_1), like the students' list.
        $all = $this->get('/admin/exam-wise-result/' . $this->exam)->assertOk()->viewData('rows');
        $this->assertSame([15.0, 12.0, 10.0, 8.0, 5.0], collect($all->items())->pluck('point')->map(function ($v) { return (float) $v; })->all());

        $ortho = $this->get('/admin/exam-wise-result/' . $this->exam . '?discipline=Orthodontics')->viewData('rows');
        $this->assertSame([5.0, 3.0, 2.0], collect($ortho->items())->pluck('point_1')->map(function ($v) { return (float) $v; })->all());

        $private = $this->get('/admin/exam-wise-result/' . $this->exam . '?discipline=Orthodontics&candidate=Private')->viewData('rows');
        $this->assertSame(2, $private->total());
    }
}
