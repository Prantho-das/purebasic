<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Exams → Questions: list, add, edit options in place, guards once an exam has been taken. */
class ExamQuestionsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $exam;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->exam = DB::table('modeltests')->insertGetId(['serial' => 0, 'exam_pattern' => 'Regular exam', 'exam_type' => 'Premium', 'name' => 'Zz Q Exam',
            'status' => 1, 'exam_in_minutes' => 50, 'ex_time' => '30', 'solve_shet' => 'null']);
    }

    private function question($text = 'Zz Q?', $multi = 0)
    {
        $id = DB::table('questions')->insertGetId(['modeltest_id' => $this->exam, 'question' => $text, 'is_multi' => $multi]);
        foreach (['Alpha', 'Beta', 'Gamma'] as $i => $o) {
            DB::table('options')->insert(['question_id' => $id, 'modeltest_id' => $this->exam, 'option' => $o, 'correct_or_not' => $i === 0 ? 1 : 0]);
        }
        return $id;
    }

    private function take()
    {
        DB::table('modeltest_answers')->insert(['student_id' => 1, 'modeltest_id' => $this->exam, 'created_at' => now()]);
    }

    public function test_list_and_forms_render()
    {
        $id = $this->question('Zz Which nerve?');
        $html = $this->get('/admin/questions/' . $this->exam)->assertOk()->getContent();
        $this->assertContains('Zz Which nerve?', $html);
        $this->assertContains('is-correct', $html);
        $this->get('/admin/add/questions/' . $this->exam)->assertOk()->assertSee('Add question 2');
        $this->get('/admin/edit/questions/' . $id)->assertOk()->assertSee('data-opt-box')->assertSee('>Beta</div>');
        $this->get('/admin/questions/99999999')->assertNotFound();
    }

    public function test_add_validates_and_saves_options()
    {
        $this->post('/admin/add/questions/' . $this->exam, ['name' => 'Zz SBA', 'is_multi' => 0, 'option' => [['text' => 'A'], ['text' => 'B']]])
            ->assertSessionHasErrors('option');   // no correct answer
        $this->post('/admin/add/questions/' . $this->exam, ['name' => 'Zz SBA', 'is_multi' => 0,
            'option' => [['text' => 'A', 'correct' => 1], ['text' => 'B'], ['text' => '']], 'next' => 'another'])
            ->assertRedirect('/admin/add/questions/' . $this->exam);
        $q = DB::table('questions')->where('question', 'Zz SBA')->first();
        $this->assertSame(0, (int) $q->is_multi);
        $this->assertSame(['A' => 1, 'B' => 0], DB::table('options')->where('question_id', $q->id)->orderBy('id')->pluck('correct_or_not', 'option')->map(function ($v) { return (int) $v; })->all());
    }

    public function test_options_can_be_bold()
    {
        $this->post('/admin/add/questions/' . $this->exam, ['name' => 'Zz Bold', 'is_multi' => 0, 'option' => [
            ['text' => '', 'html' => '<strong>Femoral</strong> nerve &amp; L2&lt;L4<script>x()</script><span style="color:red"> zz</span>', 'correct' => 1],
            ['text' => '', 'html' => '<b>  </b>Plain<br>'],
        ]])->assertSessionHasNoErrors();
        $q = DB::table('questions')->where('question', 'Zz Bold')->first();
        $opts = DB::table('options')->where('question_id', $q->id)->orderBy('id')->pluck('option')->all();
        $this->assertSame(['<b>Femoral</b> nerve & L2<L4 zz', 'Plain'], $opts);

        // Shown bold, with the literal "<" still escaped; the edit box shows it the same way.
        $this->assertSame('<b>Femoral</b> nerve &amp; L2&lt;L4 zz', \App\Support\RichText::option($opts[0]));
        $this->get('/admin/edit/questions/' . $q->id)->assertOk()->assertSee('<b>Femoral</b> nerve &amp; L2&lt;L4 zz');
        $this->get('/admin/questions/' . $this->exam)->assertOk()->assertSee('<b>Femoral</b>');

        // Unknown or broken tags never reach the page; the app gets plain text.
        $this->assertSame('&lt;i onclick=&quot;x&quot;&gt;a <b>b</b>', \App\Support\RichText::option('<i onclick="x">a <b>b'));
        $this->assertSame('Femoral nerve & L2<L4 zz', \App\Support\RichText::optionPlain($opts[0]));
        $this->assertSame(['<b>A</b>', '<b> Bold</b> rest'], \App\Support\RichText::splitFirstDot('<b>A. Bold</b> rest'));

        // The 255-character limit counts visible text only.
        $this->post('/admin/add/questions/' . $this->exam, ['name' => 'Zz Long', 'is_multi' => 0, 'option' => [
            ['html' => '<b>' . str_repeat('a', 250) . '</b>', 'correct' => 1], ['html' => 'B'],
        ]])->assertSessionHasNoErrors();
        $this->post('/admin/add/questions/' . $this->exam, ['name' => 'Zz Too long', 'is_multi' => 0, 'option' => [
            ['html' => str_repeat('a', 256), 'correct' => 1], ['html' => 'B'],
        ]])->assertSessionHasErrors('option.0.text');
    }

    public function test_edit_keeps_option_ids()
    {
        $id = $this->question();
        $ids = DB::table('options')->where('question_id', $id)->orderBy('id')->pluck('id')->all();
        $this->post('/admin/edit/questions/' . $id, ['name' => 'Zz Q reworded', 'is_multi' => 0, 'option' => [
            ['id' => $ids[0], 'text' => 'Alpha'], ['id' => $ids[1], 'text' => 'Beta fixed', 'correct' => 1], ['id' => $ids[2], 'text' => ''], ['id' => '', 'text' => 'Delta'],
        ]])->assertSessionHasNoErrors();

        $opts = DB::table('options')->where('question_id', $id)->orderBy('id')->get();
        $this->assertSame([$ids[0], $ids[1]], [$opts[0]->id, $opts[1]->id]);
        $this->assertSame('Beta fixed', $opts[1]->option);
        $this->assertSame(1, (int) $opts[1]->correct_or_not);
        $this->assertSame(0, (int) $opts[0]->correct_or_not);
        $this->assertSame('Delta', $opts[2]->option);
        $this->assertCount(3, $opts);   // Gamma removed (exam not taken)
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'question.update')->where('subject_id', $id)->exists());
    }

    public function test_a_taken_exam_keeps_its_questions_and_options()
    {
        $id = $this->question();
        $ids = DB::table('options')->where('question_id', $id)->orderBy('id')->pluck('id')->all();
        $this->take();

        $this->post('/admin/delete/questions/' . $id)->assertSessionHas('error');
        $this->assertTrue(DB::table('questions')->where('id', $id)->exists());

        $this->post('/admin/edit/questions/' . $id, ['name' => 'Zz Q?', 'is_multi' => 0, 'option' => [
            ['id' => $ids[0], 'text' => 'Alpha', 'correct' => 1], ['id' => $ids[1], 'text' => 'Beta'], ['id' => $ids[2], 'text' => ''],
        ]])->assertSessionHasErrors('option.2.text');
        $this->assertSame(3, DB::table('options')->where('question_id', $id)->count());

        $this->post('/admin/addQuestionsToTest', ['modeltest_id' => $this->exam, 'question' => ['x']])->assertSessionHas('error');
        $this->assertTrue(DB::table('questions')->where('id', $id)->exists());

        $this->assertNotContains('/admin/delete/questions/', $this->get('/admin/questions/' . $this->exam)->getContent());
    }

    public function test_delete_while_not_taken()
    {
        $id = $this->question();
        $this->post('/admin/delete/questions/' . $id)->assertSessionHas('success');
        $this->assertFalse(DB::table('questions')->where('id', $id)->exists());
        $this->assertSame(0, DB::table('options')->where('question_id', $id)->count());
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'question.delete')->where('subject_id', $id)->exists());
    }
}
