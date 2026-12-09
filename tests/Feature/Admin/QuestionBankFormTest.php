<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Question bank: topic form (subject/chapter checked, copies kept in step) and questions with options edited in place. */
class QuestionBankFormTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $subject;
    private $chapter;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->subject = DB::table('categories')->insertGetId(['name' => 'Zz_Subject', 'status' => 1]);
        $this->chapter = DB::table('chapters')->insertGetId(['cat_id' => (string) $this->subject, 'subject' => '', 'name' => 'Zz Chapter', 'status' => 1]);
    }

    private function topic()
    {
        return DB::table('question_bank_groups')->insertGetId(['serial' => 0, 'type' => 'PG_Dentistry', 'name' => 'Zz Topic', 'subject_id' => $this->subject,
            'subject' => 'Zz_Subject', 'chapter_id' => $this->chapter, 'chapter' => 'Zz Chapter', 'status' => 1]);
    }

    public function test_topic_add_edit_and_validation()
    {
        $this->get('/admin/add/question_bank_topic')->assertOk()->assertSee('Add topic');
        $this->post('/admin/upload/question_bank_topic', ['name' => 'Zz New Topic', 'subject' => $this->subject, 'chapter' => $this->chapter, 'serial' => '2'])
            ->assertSessionHasNoErrors();
        $t = DB::table('question_bank_groups')->where('name', 'Zz New Topic')->first();
        $this->assertSame('Zz Chapter', $t->chapter);
        $this->assertSame('PG_Dentistry', $t->type);

        $other = DB::table('chapters')->insertGetId(['cat_id' => '999999', 'subject' => '', 'name' => 'Elsewhere', 'status' => 1]);
        $this->post('/admin/update/question_bank_topic', ['id' => $t->id, 'name' => 'Zz', 'subject' => $this->subject, 'chapter' => $other])->assertSessionHasErrors('chapter');

        $ch2 = DB::table('chapters')->insertGetId(['cat_id' => (string) $this->subject, 'subject' => '', 'name' => 'Zz Chapter 2', 'status' => 1]);
        DB::table('question_bank_questions')->insert(['question_bank_id' => $t->id, 'type' => 'PG_Dentistry', 'subject_id' => $this->subject, 'subject' => 'Zz_Subject',
            'chapter_id' => $this->chapter, 'chapter' => 'Zz Chapter', 'question' => 'Zz?']);
        $this->post('/admin/update/question_bank_topic', ['id' => $t->id, 'name' => 'Zz New Topic', 'subject' => $this->subject, 'chapter' => $ch2, 'serial' => '2'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Zz Chapter 2', DB::table('question_bank_questions')->where('question_bank_id', $t->id)->value('chapter'));
        $this->get('/admin/edit/question_bank_topic/' . $t->id)->assertOk()->assertSee('Zz New Topic');
    }

    public function test_questions_add_edit_delete()
    {
        $topic = $this->topic();
        $this->get('/admin/add/question_bank_questions/' . $topic)->assertOk()->assertSee('Free preview');
        $this->post('/admin/add/question_bank_questions/' . $topic, ['name' => 'Zz QB?', 'is_multi' => 0, 'is_free' => 1,
            'option' => [['text' => 'Yes', 'correct' => 1], ['text' => 'No']]])->assertSessionHasNoErrors();
        $q = DB::table('question_bank_questions')->where('question', 'Zz QB?')->first();
        $this->assertSame(1, (int) $q->is_free);
        $this->assertSame('Zz Chapter', $q->chapter);
        $ids = DB::table('question_bank_options')->where('question_id', $q->id)->orderBy('id')->pluck('id')->all();

        $this->get('/admin/question_bank_questions/' . $topic)->assertOk()->assertSee('Zz QB?');
        $this->post('/admin/edit/question_bank_questions/' . $q->id, ['name' => 'Zz QB edited?', 'is_multi' => 0,
            'option' => [['id' => $ids[0], 'text' => 'Yes'], ['id' => $ids[1], 'text' => 'No', 'correct' => 1]]])->assertSessionHasNoErrors();
        $this->assertSame($ids, DB::table('question_bank_options')->where('question_id', $q->id)->orderBy('id')->pluck('id')->all());
        $this->assertSame(1, (int) DB::table('question_bank_options')->where('id', $ids[1])->value('correct_or_not'));
        $this->assertSame(0, (int) DB::table('question_bank_questions')->where('id', $q->id)->value('is_free'));

        $this->post('/admin/delete/question_bank_questions/' . $q->id)->assertSessionHas('success');
        $this->assertFalse(DB::table('question_bank_questions')->where('id', $q->id)->exists());
        $this->assertSame(0, DB::table('question_bank_options')->where('question_id', $q->id)->count());
        $this->get('/admin/solve/question_bank_topic/' . $topic)->assertRedirect('/admin/question_bank_questions/' . $topic);
    }
}
