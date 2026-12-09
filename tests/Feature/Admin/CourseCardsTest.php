<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Course cards: add/edit form, validation, how empty values are stored, old card text kept, logging. */
class CourseCardsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function card(array $over = [])
    {
        return DB::table('batchpackages')->insertGetId($over + [
            'batch_id' => $this->batch(['plan' => 'Card Batch ' . uniqid()]), 'title' => 'Zz Card', 'status' => 1, 'showing_status' => 1, 'batch_category' => 2,
        ]);
    }

    private function input(array $over = [])
    {
        return $over + ['title' => 'Zz New Card', 'batch_category' => 2, 'showing_status' => 1];
    }

    public function test_forms_render()
    {
        $batch = $this->batch(['plan' => 'Zz Prefill Batch']);
        $this->get('/admin/batchPackage/create?batch=' . $batch)->assertOk()
            ->assertSee('New course card')->assertSee('value="Zz Prefill Batch"')->assertDontSee('is-invalid');

        $id = $this->card(['title' => 'Zz Edit Card', 'fild_4' => 'null', 'fild_5' => 'Old feature text']);
        $html = $this->get('/admin/batchPackage/edit/' . $id)->assertOk()->getContent();
        $this->assertContains('Zz Edit Card', $html);
        $this->assertContains('Not a web address', $html);   // fild_5 holds old text
        $this->assertNotContains('value="null"', $html);       // 'null' shows as empty
    }

    public function test_add_stores_fields_and_empty_values_the_way_the_readers_expect()
    {
        $batch = $this->batch(['plan' => 'Zz Add Batch']);
        $this->post('/admin/batchPackage/create', $this->input([
            'batch_id' => $batch, 'coverage' => 'FCPS Part 1', 'fees' => '6500 Taka; 9500 Taka', 'duration' => '7 months',
            'schedule_link' => 'https://example.com/s', 'week_from' => '11',
        ]))->assertSessionHasNoErrors();

        $row = DB::table('batchpackages')->where('batch_id', $batch)->first();
        $this->assertSame('Zz New Card', $row->title);
        $this->assertSame('FCPS Part 1', $row->fild_1);
        $this->assertSame('6500 Taka; 9500 Taka', $row->fild_2);
        $this->assertSame('https://example.com/s', $row->fild_5);
        $this->assertNull($row->fild_4);          // empty link: NULL, so students see no broken button
        $this->assertNull($row->fild_9);
        $this->assertSame('null', $row->fild_7);  // the lesson lookups read the text 'null' as "this batch"
        $this->assertSame('11', $row->fild_8);
        $this->assertSame(1, (int) $row->status);
        $this->assertSame(1, (int) $row->showing_status);
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'course_card.create')->where('subject_id', $row->id)->exists());
    }

    public function test_validation()
    {
        $this->post('/admin/batchPackage/create', $this->input(['title' => '']))->assertSessionHasErrors(['batch_id', 'title']);

        $taken = $this->card();
        $batch = DB::table('batchpackages')->where('id', $taken)->value('batch_id');
        $this->post('/admin/batchPackage/create', $this->input(['batch_id' => $batch]))->assertSessionHasErrors('batch_id');

        $free = $this->batch();
        $this->post('/admin/batchPackage/create', $this->input(['batch_id' => $free, 'week_from' => 'abc', 'root_batch' => '99999999']))
            ->assertSessionHasErrors(['week_from', 'root_batch']);
        $this->assertFalse(DB::table('batchpackages')->where('batch_id', $free)->exists());
    }

    public function test_edit_keeps_old_card_text_and_the_cover_unless_changed()
    {
        $id = $this->card(['fild_7' => 'Zoom Live class', 'fild_8' => 'Clinical video', 'fild_6' => 'Free books', 'cover_image' => 'batch_image_old.jpg']);
        $row = DB::table('batchpackages')->where('id', $id)->first();

        $this->post('/admin/batchPackage/edit/' . $id, $this->input([
            'batch_id' => $row->batch_id, 'title' => 'Zz Renamed', 'root_batch' => 'Zoom Live class', 'week_from' => 'Clinical video', 'group_link' => 'Free books',
        ]))->assertRedirect('/admin/batchPackage/edit/' . $id)->assertSessionHasNoErrors();

        $after = DB::table('batchpackages')->where('id', $id)->first();
        $this->assertSame('Zz Renamed', $after->title);
        $this->assertSame('Zoom Live class', $after->fild_7);
        $this->assertSame('Clinical video', $after->fild_8);
        $this->assertSame('Free books', $after->fild_6);
        $this->assertSame('batch_image_old.jpg', $after->cover_image);

        $log = DB::table('admin_activity_log')->where('action', 'course_card.update')->where('subject_id', $id)->first();
        $this->assertSame(['title' => 'Zz Renamed'], array_intersect_key(json_decode($log->after, true), ['title' => 1]));
        $this->assertArrayNotHasKey('fild_7', json_decode($log->after, true));
    }

    public function test_hiding_a_card_and_choosing_its_own_batch_as_root()
    {
        $id = $this->card();
        $batch = DB::table('batchpackages')->where('id', $id)->value('batch_id');

        $this->post('/admin/batchPackage/edit/' . $id, $this->input(['batch_id' => $batch, 'showing_status' => null, 'root_batch' => (string) $batch]))
            ->assertSessionHasNoErrors();

        $row = DB::table('batchpackages')->where('id', $id)->first();
        $this->assertSame(0, (int) $row->showing_status);
        $this->assertSame('null', $row->fild_7);
    }
}
