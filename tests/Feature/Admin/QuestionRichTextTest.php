<?php

namespace Tests\Feature\Admin;

use App\Support\RichText;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Questions and explanations: rich-text editor in the admin, formatting shown to students, older plain text kept. */
class QuestionRichTextTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    const TEXT = '<p>Zz <b>bold</b> H<sub>2</sub>O</p>';
    const EXPLANATION = "<b>A. True:</b> zz one\n<i>B.</i> zz two <script>alert('zzbad')</script>";

    private function exam(array $over = [])
    {
        return DB::table('modeltests')->insertGetId($over + ['serial' => 0, 'exam_pattern' => 'Regular exam', 'exam_type' => 'Free', 'name' => 'Zz Rich Exam',
            'status' => 1, 'exam_in_minutes' => 50, 'ex_time' => '30', 'solve_shet' => 'null']);
    }

    private function question($exam, $multi = 1)
    {
        $id = DB::table('questions')->insertGetId(['modeltest_id' => $exam, 'question' => self::TEXT, 'detailss' => self::EXPLANATION, 'is_multi' => $multi]);
        DB::table('options')->insert([
            ['question_id' => $id, 'modeltest_id' => $exam, 'option' => 'A. Zz <b>raw</b>', 'correct_or_not' => 1],
            ['question_id' => $id, 'modeltest_id' => $exam, 'option' => 'B. No', 'correct_or_not' => 0],
        ]);
        return $id;
    }

    private function assertShown($html, $withExplanation, $boldOptions = false)
    {
        $this->assertContains('question-text.css', $html);
        $this->assertContains(self::TEXT, $html);
        $this->assertNotContains('zzbad', $html);
        if ($boldOptions) {
            $this->assertContains('Zz <b>raw</b>', $html);   // exam options may be bold
        } else {
            $this->assertContains('&lt;b&gt;raw&lt;/b&gt;', $html);   // question bank options stay plain text
        }
        if ($withExplanation) {
            $this->assertRegExp('#<b>A\. True:</b> zz one<br>\s*<i>B\.</i> zz two#', $html);
        }
    }

    public function test_rendering_of_new_and_older_text()
    {
        $this->assertSame('more potent when &lt;10%GFR?', RichText::question('more potent when <10%GFR?'));
        $this->assertSame('a &lt;x@mail.com&gt; b', RichText::question('a <x@mail.com> b'));
        $this->assertSame('R &amp; D', RichText::question('R &amp; D'));
        $this->assertSame('', RichText::question(null));
        $this->assertSame('One<br><img src="/uploads/a b.jpeg" alt=""><br>two<br><img src="/uploads/c.jpeg" alt="">',
            RichText::question('One\nsrc:uploads/a b.jpeg\ntwo\nsrc:uploads/c.jpeg'));
        // the same marks after the text went through the editor
        $this->assertSame('<p>One<br><img src="/uploads/a.jpeg" alt=""></p>', RichText::question('<p>One\nsrc:uploads/a.jpeg</p>'));
        $this->assertSame('One\nsrc:uploads/a.jpeg', RichText::questionEditable('One\nsrc:uploads/a.jpeg'));
        $this->assertSame('<b>SG</b> &lt;1.012<br>' . "\n" . '<b>B</b> p&lt;0.05', RichText::question("<b>SG</b> <1.012\n<b>B</b> p<0.05"));
        $this->assertNotContains('<img', RichText::question('src:x" onerror="alert(1)'  . '\n<b>y</b>'));
        $this->assertSame('<b>x</b>', RichText::question('<b onclick="alert(1)">x</b>'));
    }

    public function test_exam_question_is_cleaned_on_save_and_edited_with_the_editor()
    {
        $this->actingAs($this->admin());
        $exam = $this->exam();
        $options = [['text' => 'A', 'correct' => 1], ['text' => 'B']];
        $this->post('/admin/add/questions/' . $exam, ['name' => self::TEXT . '<script>x</script>', 'detailss' => '<p onclick="x()">Why<sup>2</sup></p>', 'is_multi' => 0, 'option' => $options])
            ->assertSessionHasNoErrors();
        $q = DB::table('questions')->where('modeltest_id', $exam)->first();
        $this->assertSame(self::TEXT, $q->question);
        $this->assertSame('<p>Why<sup>2</sup></p>', $q->detailss);

        $html = $this->get('/admin/edit/questions/' . $q->id)->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-rich-scripts>'));
        $this->assertContains(e(self::TEXT), $html);
        $this->assertContains(self::TEXT, $this->get('/admin/questions/' . $exam)->assertOk()->getContent());

        // an "empty" editor still sends markup
        $this->post('/admin/add/questions/' . $exam, ['name' => '<p><br></p>', 'is_multi' => 0, 'option' => $options])->assertSessionHasErrors('name');
    }

    public function test_question_bank_question_is_cleaned_and_shown()
    {
        $this->actingAs($this->admin());
        $topic = DB::table('question_bank_groups')->insertGetId(['serial' => 0, 'type' => 'PG_Dentistry', 'name' => 'Zz Topic', 'subject_id' => 1,
            'subject' => 'Zz', 'chapter_id' => 1, 'chapter' => 'Zz', 'status' => 1]);
        $options = [['text' => 'Zz <b>raw</b>', 'correct' => 1], ['text' => 'B']];
        $this->post('/admin/add/question_bank_questions/' . $topic, ['name' => self::TEXT, 'detailss' => '<p onclick="x()">Why</p>', 'is_multi' => 0, 'is_free' => 1, 'option' => $options])
            ->assertSessionHasNoErrors();
        $q = DB::table('question_bank_questions')->where('question_bank_id', $topic)->first();
        $this->assertSame([self::TEXT, '<p>Why</p>'], [$q->question, $q->detailss]);
        $this->post('/admin/add/question_bank_questions/' . $topic, ['name' => '<p>&nbsp;</p>', 'is_multi' => 0, 'option' => $options])->assertSessionHasErrors('name');

        DB::table('question_bank_questions')->where('id', $q->id)->update(['detailss' => self::EXPLANATION]);
        $modelTest = \App\QuestionBank::find($topic);
        foreach (['question_answer', 'free_question_answer'] as $view) {
            $this->assertShown($this->page('website.question_bank.' . $view, compact('modelTest')), true);
        }
    }

    public function test_exam_result_quiz_and_clinical_case_pages()
    {
        $student = $this->student();
        $exam = $this->exam();
        $this->question($exam, 1);
        $this->question($exam, 0);
        $answer = DB::table('modeltest_answers')->insertGetId(['student_id' => $student, 'modeltest_id' => $exam, 'created_at' => now()]);
        $data = ['modelTest' => \App\Modeltest::find($exam), 'modelTestAnswer' => \App\Modeltest_answer::find($answer), 'answeredOptions' => []];

        foreach (['question' => false, 'quiz' => false, 'clinical_case_question' => false, 'question_answer' => true, 'clinical_case_answer' => true] as $view => $explains) {
            $this->assertShown($this->page('user.' . $view, $data), $explains, true);
        }
    }

    /** A student page rendered as in a request (views expect the shared $errors). */
    private function page($view, array $data)
    {
        return view($view, $data + ['errors' => new \Illuminate\Support\ViewErrorBag()])->render();
    }
}
