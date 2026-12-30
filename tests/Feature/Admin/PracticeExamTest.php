<?php

namespace Tests\Feature\Admin;

use App\Support\PracticeExams;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Practice exams: admin sets them up (marks, timer, negative marks, subject/chapter, access), students take them. */
class PracticeExamTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $subject;
    private $chapter;

    protected function setUp()
    {
        parent::setUp();
        $this->subject = DB::table('categories')->insertGetId(['name' => 'Zz_Practice_Subject', 'status' => 1]);
        $this->chapter = DB::table('chapters')->insertGetId(['cat_id' => (string) $this->subject, 'subject' => '', 'name' => 'Zz Practice Chapter', 'status' => 1]);
    }

    // ----- fixtures ----------------------------------------------------------------------------

    private function examData(array $over = [])
    {
        return $over + ['title' => 'Zz Practice One', 'subject_id' => $this->subject, 'chapter_id' => $this->chapter, 'duration_minutes' => 20,
            'sba_mark' => 1, 'sba_negative' => 0.25, 'mcq_mark' => 0.2, 'mcq_negative' => 0.05, 'access' => 'all', 'show_answers' => 1, 'is_active' => 1];
    }

    private function exam(array $over = [])
    {
        return DB::table('practice_exams')->insertGetId($this->examData($over) + ['created_at' => now(), 'updated_at' => now()]);
    }

    /** @param array $options [text => correct] */
    private function question($exam, $text, array $options, $multi = 0)
    {
        $id = DB::table('practice_questions')->insertGetId(['practice_exam_id' => $exam, 'serial' => 1, 'question' => $text, 'is_multi' => $multi,
            'created_at' => now(), 'updated_at' => now()]);
        foreach ($options as $o => $c) {
            DB::table('practice_options')->insert(['question_id' => $id, 'practice_exam_id' => $exam, 'option' => $o, 'correct_or_not' => $c]);
        }
        return $id;
    }

    private function opt($qid, $text)
    {
        return (int) DB::table('practice_options')->where('question_id', $qid)->where('option', $text)->value('id');
    }

    private function as_student($s)
    {
        return $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')]);
    }

    /** An exam with one SBA (A right) and one MCQ (P true, Q false, R true). */
    private function standard(array $over = [])
    {
        $e = $this->exam($over);
        $sba = $this->question($e, 'Zz Which bone?', ['Femur' => 1, 'Tibia' => 0, 'Ulna' => 0]);
        $mcq = $this->question($e, 'Zz True or false?', ['P' => 1, 'Q' => 0, 'R' => 1], 1);
        return [$e, $sba, $mcq];
    }

    private function startAs($s, $exam)
    {
        $this->as_student($s)->post('/practice-exams/' . $exam . '/start')->assertRedirect();
        return DB::table('practice_attempts')->where('practice_exam_id', $exam)->where('student_id', $s)->orderBy('id', 'desc')->first();
    }

    // ----- admin -------------------------------------------------------------------------------

    public function test_admin_creates_an_exam_with_marks_timer_and_subject_chapter()
    {
        $this->actingAs($this->admin());
        $this->get('/admin/practice-exams')->assertOk();
        $this->get('/admin/practice-exams/create')->assertOk()->assertSee('Zz Practice Chapter');

        $res = $this->post('/admin/practice-exams', $this->examData(['subject_id' => '']))->assertSessionHasNoErrors();
        $e = DB::table('practice_exams')->where('title', 'Zz Practice One')->first();
        $res->assertRedirect('/admin/practice-exams/' . $e->id . '/questions');
        // the chapter fills in its subject
        $this->assertSame($this->subject, (int) $e->subject_id);
        $this->assertSame(20, (int) $e->duration_minutes);
        $this->assertEquals(0.25, (float) $e->sba_negative);
        $this->assertEquals(0.05, (float) $e->mcq_negative);

        $this->get('/admin/practice-exams')->assertSee('Zz Practice One');
        $this->get('/admin/practice-exams/' . $e->id . '/edit')->assertOk()->assertSee('Zz Practice One');
        $this->post('/admin/practice-exams/' . $e->id, $this->examData(['title' => 'Zz Practice Renamed', 'duration_minutes' => 45]))->assertSessionHasNoErrors();
        $this->assertSame(45, (int) $this->row('practice_exams', $e->id)->duration_minutes);
    }

    public function test_exam_validation()
    {
        $this->actingAs($this->admin());
        $other = DB::table('categories')->insertGetId(['name' => 'Zz_Other_Subject', 'status' => 1]);
        $this->post('/admin/practice-exams', $this->examData(['subject_id' => $other]))->assertSessionHasErrors('chapter_id');
        $this->post('/admin/practice-exams', $this->examData(['access' => 'batches']))->assertSessionHasErrors('batches');
        $this->post('/admin/practice-exams', $this->examData(['title' => '', 'duration_minutes' => 0]))->assertSessionHasErrors(['title', 'duration_minutes']);
        $this->post('/admin/practice-exams', $this->examData(['sba_negative' => -1]))->assertSessionHasErrors('sba_negative');

        $b = $this->batch(['plan' => 'Zz Practice batch']);
        $this->post('/admin/practice-exams', $this->examData(['access' => 'batches', 'batches' => [$b]]))->assertSessionHasNoErrors();
        $e = DB::table('practice_exams')->where('title', 'Zz Practice One')->first();
        $this->assertSame([$b], DB::table('practice_exam_batches')->where('practice_exam_id', $e->id)->pluck('batch_id')->map(function ($v) { return (int) $v; })->all());
    }

    public function test_admin_adds_edits_and_deletes_questions_with_the_shared_form()
    {
        $this->actingAs($this->admin());
        $e = $this->exam();
        $this->get('/admin/practice-exams/' . $e . '/questions')->assertOk()->assertSee('Copy questions');
        $this->get('/admin/practice-exams/' . $e . '/questions/add')->assertOk()->assertSee('data-opt-box');

        $this->post('/admin/practice-exams/' . $e . '/questions/add', ['name' => 'Zz SBA?', 'is_multi' => 0, 'option' => [['text' => 'A'], ['text' => 'B']]])
            ->assertSessionHasErrors('option');
        $this->post('/admin/practice-exams/' . $e . '/questions/add', ['name' => 'Zz SBA?', 'is_multi' => 0,
            'option' => [['text' => 'A', 'correct' => 1], ['text' => 'B'], ['text' => '']]])->assertSessionHasNoErrors();
        $q = DB::table('practice_questions')->where('practice_exam_id', $e)->where('question', 'Zz SBA?')->first();
        $this->assertNotNull($q);
        $ids = DB::table('practice_options')->where('question_id', $q->id)->orderBy('id')->pluck('id')->all();
        $this->assertCount(2, $ids);
        $this->get('/admin/practice-exams/' . $e . '/questions')->assertSee('Zz SBA?');

        $this->get('/admin/practice-exams/question/' . $q->id)->assertOk()->assertSee('Zz SBA?');
        $this->post('/admin/practice-exams/question/' . $q->id, ['name' => 'Zz SBA reworded?', 'is_multi' => 0, 'option' => [
            ['id' => $ids[0], 'text' => 'A'], ['id' => $ids[1], 'text' => 'B fixed', 'correct' => 1]]])->assertSessionHasNoErrors();
        $this->assertSame('Zz SBA reworded?', $this->row('practice_questions', $q->id)->question);
        $this->assertSame($ids, DB::table('practice_options')->where('question_id', $q->id)->orderBy('id')->pluck('id')->all());
        $this->assertSame(1, (int) $this->row('practice_options', $ids[1])->correct_or_not);

        $this->post('/admin/practice-exams/question-delete/' . $q->id)->assertSessionHas('success');
        $this->assertNull($this->row('practice_questions', $q->id));
        $this->assertSame(0, DB::table('practice_options')->where('question_id', $q->id)->count());
    }

    public function test_questions_and_exam_cannot_be_deleted_once_taken()
    {
        [$e, $sba] = $this->standard();
        $s = $this->student();
        $this->startAs($s, $e);
        $this->actingAs($this->admin());
        $this->post('/admin/practice-exams/question-delete/' . $sba)->assertSessionHas('error');
        $this->post('/admin/practice-exams/' . $e . '/delete')->assertSessionHas('error');
        $this->assertNotNull($this->row('practice_exams', $e));

        $empty = $this->exam(['title' => 'Zz Empty']);
        $this->post('/admin/practice-exams/' . $empty . '/delete')->assertSessionHas('success');
        $this->assertNull($this->row('practice_exams', $empty));
    }

    public function test_copy_from_an_exam_and_from_the_question_bank_skips_duplicates()
    {
        $this->actingAs($this->admin());
        $e = $this->exam();
        $m = DB::table('modeltests')->insertGetId(['serial' => 0, 'exam_pattern' => 'Regular exam', 'exam_type' => 'Premium', 'name' => 'Zz Source exam',
            'status' => 1, 'exam_in_minutes' => 50, 'ex_time' => '30', 'solve_shet' => 'null']);
        $q1 = DB::table('questions')->insertGetId(['modeltest_id' => $m, 'question' => 'Zz Copied SBA?', 'is_multi' => 0, 'detailss' => 'Zz why']);
        DB::table('options')->insert([['question_id' => $q1, 'option' => 'Yes', 'correct_or_not' => 1], ['question_id' => $q1, 'option' => 'No', 'correct_or_not' => 0]]);
        $q2 = DB::table('questions')->insertGetId(['modeltest_id' => $m, 'question' => 'Zz One option only', 'is_multi' => 0]);
        DB::table('options')->insert(['question_id' => $q2, 'option' => 'Only', 'correct_or_not' => 1]);

        $this->get('/admin/practice-exams/' . $e . '/copy?find=Zz+Source')->assertOk()->assertSee('Zz Source exam');
        $this->get('/admin/practice-exams/' . $e . '/copy?exam=' . $m)->assertOk()->assertSee('Zz Copied SBA?');
        $this->post('/admin/practice-exams/' . $e . '/copy', ['from' => 'exam', 'ids' => [$q1, $q2]])->assertSessionHas('success');
        $copy = DB::table('practice_questions')->where('practice_exam_id', $e)->get();
        $this->assertCount(1, $copy);
        $this->assertSame('questions:' . $q1, $copy[0]->copied_from);
        $this->assertSame('Zz why', $copy[0]->detailss);
        $this->assertSame(['Yes' => 1, 'No' => 0], DB::table('practice_options')->where('question_id', $copy[0]->id)->orderBy('id')->pluck('correct_or_not', 'option')->map(function ($v) { return (int) $v; })->all());
        // again: already there
        $this->post('/admin/practice-exams/' . $e . '/copy', ['from' => 'exam', 'ids' => [$q1]]);
        $this->assertSame(1, DB::table('practice_questions')->where('practice_exam_id', $e)->count());

        $t = DB::table('question_bank_groups')->insertGetId(['serial' => 0, 'type' => 'PG', 'name' => 'Zz Topic', 'subject_id' => $this->subject, 'subject' => 'Zz_Practice_Subject', 'chapter_id' => $this->chapter, 'chapter' => 'Zz Practice Chapter', 'status' => 1]);
        $b = DB::table('question_bank_questions')->insertGetId(['question_bank_id' => $t, 'type' => 'PG', 'subject_id' => $this->subject, 'subject' => 'Zz_Practice_Subject',
            'chapter_id' => $this->chapter, 'chapter' => 'Zz Practice Chapter', 'question' => 'Zz Bank MCQ?', 'is_multi' => 1, 'status' => 1]);
        DB::table('question_bank_options')->insert([['question_id' => $b, 'option' => 'T1', 'correct_or_not' => 1], ['question_id' => $b, 'option' => 'F1', 'correct_or_not' => 0]]);
        $this->get('/admin/practice-exams/' . $e . '/copy?from=bank&subject=' . $this->subject . '&chapter=' . $this->chapter)->assertOk()->assertSee('Zz Bank MCQ?');
        $this->post('/admin/practice-exams/' . $e . '/copy', ['from' => 'bank', 'ids' => [$b]])->assertSessionHas('success');
        $bq = DB::table('practice_questions')->where('copied_from', 'qb:' . $b)->first();
        $this->assertSame(1, (int) $bq->is_multi);
    }

    // ----- grading -----------------------------------------------------------------------------

    public function test_grading_sba_and_mcq_with_negative_marks_and_blanks()
    {
        [$e, $sba, $mcq] = $this->standard();
        $exam = $this->row('practice_exams', $e);
        $questions = PracticeExams::questionsFor((object) ['practice_exam_id' => $e, 'question_order' => json_encode([$sba, $mcq])]);
        $p = $this->opt($mcq, 'P'); $q = $this->opt($mcq, 'Q'); $r = $this->opt($mcq, 'R');

        // SBA right (+1); MCQ: P right (+0.2), Q wrong (−0.05), R blank (0)
        $g = PracticeExams::grade($exam, $questions, PracticeExams::cleanAnswers($questions, [$sba => $this->opt($sba, 'Femur'), $mcq => [$p => 1, $q => 1]]));
        $this->assertEquals(1.15, $g['score']);
        $this->assertEquals(1.6, $g['total']);   // 1 + 3 × 0.2
        $this->assertSame([1, 0, 1, 1, 0], [$g['sba_right'], $g['sba_wrong'], $g['mcq_right'], $g['mcq_wrong'], $g['unanswered']]);

        // SBA wrong (−0.25), MCQ blank
        $g = PracticeExams::grade($exam, $questions, PracticeExams::cleanAnswers($questions, [$sba => $this->opt($sba, 'Tibia')]));
        $this->assertEquals(-0.25, $g['score']);
        $this->assertSame(1, $g['unanswered']);
        $this->assertEquals(-0.25, $g['per'][$sba]);

        // nothing answered; foreign option ids are dropped
        $clean = PracticeExams::cleanAnswers($questions, [$sba => 999999, $mcq => [999999 => 1], 424242 => 1]);
        $g = PracticeExams::grade($exam, $questions, $clean);
        $this->assertEquals(0, $g['score']);
        $this->assertSame(2, $g['unanswered']);
    }

    // ----- students ----------------------------------------------------------------------------

    public function test_student_takes_saves_submits_and_retakes()
    {
        [$e, $sba, $mcq] = $this->standard();
        $s = $this->student();
        $this->as_student($s)->get('/practice-exams')->assertOk()->assertSee('Zz Practice One')->assertSee('Zz Practice Chapter');
        $this->as_student($s)->get('/practice-exams/' . $e)->assertOk()->assertSee('Start the exam')->assertDontSee('@if')->assertSee('you can leave it');

        $a = $this->startAs($s, $e);
        $this->assertSame('running', $a->status);
        $this->as_student($s)->get('/practice-exams/attempt/' . $a->id)->assertOk()->assertSee('Zz Which bone?')->assertSee('data-pt-timer', false);
        // starting again resumes the same attempt
        $this->assertSame($a->id, $this->startAs($s, $e)->id);

        $right = $this->opt($sba, 'Femur');
        $this->as_student($s)->postJson('/practice-exams/attempt/' . $a->id . '/save', ['answers' => [$sba => $right]])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame([(string) $sba => $right], json_decode($this->row('practice_attempts', $a->id)->answers, true));

        $ans = json_encode([$sba => $right, $mcq => [$this->opt($mcq, 'P') => 1, $this->opt($mcq, 'Q') => 0, $this->opt($mcq, 'R') => 1]]);
        $this->as_student($s)->post('/practice-exams/attempt/' . $a->id . '/submit', ['answers' => $ans])->assertRedirect('/practice-exams/attempt/' . $a->id . '/result');
        $done = $this->row('practice_attempts', $a->id);
        $this->assertSame('submitted', $done->status);
        $this->assertEquals(1.6, (float) $done->score);
        $this->assertEquals(100, (float) $done->percentage);

        $this->as_student($s)->get('/practice-exams/attempt/' . $a->id . '/result')->assertOk()->assertSee('Take it again')->assertSee('Femur')->assertDontSee('@if')->assertSee('0.25 each wrong');
        // a submitted attempt can't be changed
        $this->as_student($s)->postJson('/practice-exams/attempt/' . $a->id . '/save', ['answers' => []])->assertStatus(409);
        $this->as_student($s)->get('/practice-exams/attempt/' . $a->id)->assertRedirect('/practice-exams/attempt/' . $a->id . '/result');

        // unlimited retakes
        $b = $this->startAs($s, $e);
        $this->assertNotEquals($a->id, $b->id);
        $this->as_student($s)->post('/practice-exams/attempt/' . $b->id . '/submit', ['answers' => '{}']);
        $this->assertSame(2, DB::table('practice_attempts')->where('student_id', $s)->where('status', 'submitted')->count());
        $this->as_student($s)->get('/practice-exams/' . $e)->assertSee('Take it again')->assertSee('Your attempts');
    }

    public function test_answers_after_the_time_are_ignored()
    {
        [$e, $sba] = $this->standard();
        $s = $this->student();
        $a = $this->startAs($s, $e);
        $wrong = $this->opt($sba, 'Tibia');
        $this->as_student($s)->postJson('/practice-exams/attempt/' . $a->id . '/save', ['answers' => [$sba => $wrong]])->assertOk();

        // the time ran out (past the grace period)
        DB::table('practice_attempts')->where('id', $a->id)->update(['deadline_at' => Carbon::now()->subSeconds(PracticeExams::GRACE + 60)]);
        $this->as_student($s)->postJson('/practice-exams/attempt/' . $a->id . '/save', ['answers' => [$sba => $this->opt($sba, 'Femur')]])->assertStatus(409);
        $this->as_student($s)->post('/practice-exams/attempt/' . $a->id . '/submit', ['answers' => json_encode([$sba => $this->opt($sba, 'Femur')])]);
        $done = $this->row('practice_attempts', $a->id);
        $this->assertSame('submitted', $done->status);
        $this->assertEquals(-0.25, (float) $done->score);   // the saved (wrong) answer counts
        $this->assertSame(1, (int) $done->timed_out);
    }

    public function test_access_by_batch_and_ownership()
    {
        $b = $this->batch(['plan' => 'Zz Practice batch']);
        [$e] = $this->standard(['access' => 'batches']);
        DB::table('practice_exam_batches')->insert(['practice_exam_id' => $e, 'batch_id' => $b]);

        $out = $this->student(['email' => 'out@example.test']);
        $this->as_student($out)->get('/practice-exams')->assertOk()->assertDontSee('Zz Practice One');
        $this->as_student($out)->get('/practice-exams/' . $e)->assertNotFound();
        $this->as_student($out)->post('/practice-exams/' . $e . '/start')->assertRedirect('/practice-exams');
        $this->assertSame(0, DB::table('practice_attempts')->where('student_id', $out)->count());

        $in = $this->student(['email' => 'in@example.test']);
        $this->enrolment($in, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('+30 days'))]);
        $this->as_student($in)->get('/practice-exams')->assertSee('Zz Practice One');
        $a = $this->startAs($in, $e);
        $this->assertNotNull($a);

        // someone else's attempt
        $this->as_student($out)->get('/practice-exams/attempt/' . $a->id)->assertNotFound();
        $this->as_student($out)->postJson('/practice-exams/attempt/' . $a->id . '/save', ['answers' => []])->assertNotFound();
        $this->as_student($out)->get('/practice-exams/attempt/' . $a->id . '/result')->assertNotFound();

        // closed exams are hidden
        DB::table('practice_exams')->where('id', $e)->update(['is_active' => 0]);
        $this->as_student($in)->get('/practice-exams')->assertDontSee('Zz Practice One');
    }

    public function test_guests_are_sent_to_login()
    {
        $this->get('/practice-exams')->assertRedirect();
        $this->assertFalse($this->get('/practice-exams')->isOk());
    }

    public function test_admin_sees_results_and_profile_links_the_page()
    {
        [$e, $sba] = $this->standard();
        $s = $this->student(['name' => 'Zz Practice Taker']);
        $a = $this->startAs($s, $e);
        $this->as_student($s)->post('/practice-exams/attempt/' . $a->id . '/submit', ['answers' => json_encode([$sba => $this->opt($sba, 'Femur')])]);

        $this->actingAs($this->admin());
        $this->get('/admin/practice-exams/' . $e . '/results')->assertOk()->assertSee('Zz Practice Taker');
        $this->post('/admin/practice-exams/' . $e . '/toggle');
        $this->assertSame(0, (int) $this->row('practice_exams', $e)->is_active);
    }

    public function test_profile_overview_links_practice_exams_only_when_there_are_some()
    {
        $s = $this->student();
        $this->as_student($s)->get('/student/profile/' . $s)->assertOk()->assertDontSee(route('practice.index'));
        $this->standard();
        $this->as_student($s)->get('/student/profile/' . $s)->assertOk()->assertSee(route('practice.index'))->assertSee('timed exam');
    }
}
