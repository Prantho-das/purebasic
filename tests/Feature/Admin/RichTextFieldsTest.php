<?php

namespace Tests\Feature\Admin;

use App\Support\RichText;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Rich text in notices and help answers: cleaned on save, formatted for students, old plain text kept readable. */
class RichTextFieldsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_show_keeps_plain_text_readable_and_cleans_html()
    {
        $this->assertSame('<p>Line one<br>' . "\n" . 'Line 3 &lt; 5 &amp; &quot;two&quot;</p><p>Second para</p>', RichText::show("Line one\nLine 3 < 5 & \"two\"\n\nSecond para"));
        $this->assertSame('<p><strong>Hi</strong></p>', RichText::show('<p><strong>Hi</strong><script>alert(1)</script></p>'));
        $this->assertSame('', RichText::show('   '));
        $this->assertFalse(RichText::isHtml('3 < 5 and 6 > 2'));
    }

    public function test_notice_is_cleaned_on_save_and_formatted_for_enrolled_students()
    {
        $this->actingAs($this->admin());
        $b = $this->batch(['plan' => 'Zz Notice Batch']);
        $this->post('/admin/upload/notice', ['title' => 'Zz Rich notice', 'batch' => [$b],
            'notic' => '<p>Class at <strong>8 pm</strong></p><ul><li>Bring notes</li></ul><img src=x onerror=alert(1)><script>alert(2)</script>'])
            ->assertRedirect();
        $stored = DB::table('notices')->where('name', 'Zz Rich notice')->value('notice');
        $this->assertSame('<p>Class at <strong>8 pm</strong></p><ul><li>Bring notes</li></ul>', $stored);

        $id = DB::table('notices')->where('name', 'Zz Rich notice')->value('id');
        $this->post('/admin/update/notice', ['id' => $id, 'title' => 'Zz Rich notice', 'notic' => '<p onclick="x()">Moved to <em>9 pm</em></p>'])->assertRedirect();
        $this->assertSame('<p>Moved to <em>9 pm</em></p>', DB::table('notices')->where('id', $id)->value('notice'));
        $this->get('/admin/edit/notice/' . $id)->assertOk()->assertSee('data-rich-text');

        // an enrolled student sees the formatting; an old plain-text notice keeps its line breaks
        $s = $this->student();
        $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d H:i:s', strtotime('+30 days'))]);
        DB::table('notices')->insert(['name' => 'Zz Plain notice', 'batch_id' => (string) $b, 'notice' => "First line\nSecond line & more", 'status' => 1, 'updated_at' => now()]);
        \Illuminate\Support\Facades\Auth::logout();
        $html = $this->withSession(['id' => $s])->get('/notices')->assertOk()->getContent();
        $this->assertContains('Moved to <em>9 pm</em>', $html);
        $this->assertContains('First line<br>', $html);
        $this->assertContains('Second line &amp; more', $html);
    }

    public function test_help_answer_is_rich_and_a_tutorial_keeps_its_link()
    {
        $this->actingAs($this->admin());
        $this->get('/admin/help/add')->assertOk()->assertSee('Tutorial video')->assertSee('data-rich-text');

        $this->post('/admin/help/add', ['title' => 'Zz How do I pay?', 'serial' => 1, 'is_tutorial' => 0,
            'answer' => '<p>Use <strong>bKash</strong> <a href="javascript:alert(1)">here</a></p>'])->assertRedirect('/admin/help');
        $answer = DB::table('help')->where('title', 'Zz How do I pay?')->first();
        $this->assertSame('<p>Use <strong>bKash</strong> here</p>', $answer->details);

        $this->post('/admin/help/add', ['title' => 'Zz Video', 'is_tutorial' => 1, 'video_url' => ''])->assertSessionHasErrors('video_url');
        $this->post('/admin/help/add', ['title' => 'Zz Empty answer', 'is_tutorial' => 0, 'answer' => '<p> </p>'])->assertSessionHasErrors('answer');
        $this->post('/admin/help/add', ['title' => 'Zz Video', 'serial' => 2, 'is_tutorial' => 1, 'video_url' => 'https://www.youtube.com/watch?v=abc123', 'answer' => '<p>ignored</p>'])->assertRedirect('/admin/help');
        $this->assertSame('https://www.youtube.com/watch?v=abc123', DB::table('help')->where('title', 'Zz Video')->value('details'));

        $long = '<p>' . str_repeat('Long answer text. ', 60) . '</p>';
        $this->post('/admin/help/update', ['helpid' => $answer->id, 'title' => 'Zz How do I pay?', 'is_tutorial' => 0, 'answer' => $long])->assertRedirect('/admin/help');
        $this->assertGreaterThan(500, strlen(DB::table('help')->where('id', $answer->id)->value('details')));
        $this->get('/admin/help/update/' . $answer->id)->assertOk()->assertSee('Long answer text.');

        $this->get('/help')->assertOk()->assertSee('Long answer text.');
    }
}
