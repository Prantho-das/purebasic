<?php

namespace Tests\Feature\Admin;

use App\Mentor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MentorOrderTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function mentor($name, $serial = null, $updated = '2026-01-01 00:00:00')
    {
        return DB::table('mentors')->insertGetId(['name' => $name, 'designation' => 'Dr', 'image' => '', 'status' => 1,
            'serial' => $serial, 'created_at' => $updated, 'updated_at' => $updated]);
    }

    public function test_numbered_mentors_come_first_then_the_old_order()
    {
        DB::table('mentors')->delete();
        $this->mentor('Old', null, '2026-01-01 00:00:00');
        $this->mentor('Recent', null, '2026-06-01 00:00:00');
        $this->mentor('Second', 2);
        $this->mentor('First', 1);

        $this->assertSame(['First', 'Second', 'Recent', 'Old'], Mentor::ordered()->pluck('name')->all());

        $this->actingAs($this->admin());
        $this->assertSame(['First', 'Second', 'Recent', 'Old'], $this->get('/admin/all/mentors')->assertOk()->viewData('mentors')->pluck('name')->all());
    }

    public function test_save_order_writes_only_the_serial()
    {
        $this->actingAs($this->admin());
        $a = $this->mentor('A', 1);
        $b = $this->mentor('B');

        $this->post('/admin/mentors/order', ['serial' => [$a => '', $b => '1', 999999 => '3']])
            ->assertRedirect('/admin/all/mentors')->assertSessionHas('success');

        $this->assertNull($this->row('mentors', $a)->serial);
        $this->assertSame(1, (int) $this->row('mentors', $b)->serial);
        $this->assertSame('2026-01-01 00:00:00', $this->row('mentors', $b)->updated_at);   // dates untouched
    }

    public function test_bad_numbers_are_refused()
    {
        $this->actingAs($this->admin());
        $a = $this->mentor('A', 4);
        $this->post('/admin/mentors/order', ['serial' => [$a => '0']])->assertSessionHasErrors('serial.' . $a);
        $this->post('/admin/mentors/order', ['serial' => [$a => 'x']])->assertSessionHasErrors('serial.' . $a);
        $this->assertSame(4, (int) $this->row('mentors', $a)->serial);
    }

    public function test_guests_cannot_reorder()
    {
        $a = $this->mentor('A', 4);
        $this->post('/admin/mentors/order', ['serial' => [$a => '1']]);
        $this->assertSame(4, (int) $this->row('mentors', $a)->serial);
    }
}
