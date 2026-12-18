<?php

namespace Tests\Feature\Payments;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** "Your details" step between Enroll and payment: /updateInfo/{student}/batch/{batch}. */
class UpdateInfoTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function as($id)
    {
        return $this->withSession(['id' => $id, 'api_token' => DB::table('students')->where('id', $id)->value('api_token')]);
    }

    public function test_page_asks_only_for_missing_details_and_shows_the_course()
    {
        $batch = $this->batch(['plan' => 'Zz Local Anesthesia', 'ammount' => '500 Taka', 'courier' => 1]);
        $me = $this->student(['email' => null, 'mobile' => '01711000001', 'whatsapp_number' => '01811000001']);

        $this->as($me)->get('/updateInfo/' . $me . '/batch/' . $batch)->assertOk()
            ->assertSee('Zz Local Anesthesia')->assertSee('500 Taka')->assertSee('Continue to payment')
            ->assertSee('name="email"', false)->assertSee('name="password"', false)->assertSee('name="address"', false)
            ->assertDontSee('name="phone_number"', false)->assertDontSee('name="name"', false)
            ->assertSee('value="01811000001"', false);   // WhatsApp filled in
    }

    public function test_another_students_details_cannot_be_seen_or_changed()
    {
        $batch = $this->batch(['plan' => 'Zz batch']);
        $me = $this->student(['mobile' => '01711000002']);
        $other = $this->student(['mobile' => '01711000003', 'email' => null, 'name' => 'Victim']);

        $this->as($me)->get('/updateInfo/' . $other . '/batch/' . $batch)->assertRedirect('/updateInfo/' . $me . '/batch/' . $batch);
        $this->as($me)->post('/updateInfo/' . $other . '/batch/' . $batch, [
            'email' => 'hacker@example.test', 'password' => 'hacked123', 'password_confirmation' => 'hacked123', 'whatsapp_number' => '0170000',
        ])->assertRedirect('/student/profile/' . $me);
        $this->assertNull(DB::table('students')->where('id', $other)->value('email'));
        $this->assertNull(DB::table('students')->where('id', $other)->value('password'));
    }

    public function test_saves_missing_details_then_goes_to_payment()
    {
        $batch = $this->batch(['plan' => 'Zz batch', 'courier' => 1]);
        $me = $this->student(['email' => null, 'mobile' => '01711000004', 'name' => 'Real Name']);

        $this->as($me)->post('/updateInfo/' . $me . '/batch/' . $batch, [
            'email' => 'me4@example.test', 'password' => 'secret12', 'password_confirmation' => 'secret12',
            'whatsapp_number' => '+880 1711-000004', 'address' => '', 'name' => 'Changed', 'phone_number' => '01999999999',
        ])->assertRedirect('/payment/' . $batch)->assertSessionHasNoErrors();

        $row = DB::table('students')->where('id', $me)->first();
        $this->assertSame('me4@example.test', $row->email);
        $this->assertSame('+880 1711-000004', $row->whatsapp_number);
        $this->assertNotEmpty($row->password);
        $this->assertSame('Real Name', $row->name);        // already set: not changed here
        $this->assertSame('01711000004', $row->mobile);    // the login number is not changed here
    }

    public function test_bad_input_is_refused_with_messages()
    {
        $batch = $this->batch(['plan' => 'Zz batch']);
        $this->student(['email' => 'taken@example.test', 'mobile' => '01711000005']);
        $me = $this->student(['email' => null, 'mobile' => '01711000006']);

        $this->as($me)->from('/updateInfo/' . $me . '/batch/' . $batch)->post('/updateInfo/' . $me . '/batch/' . $batch, [
            'email' => 'taken@example.test', 'password' => '123', 'password_confirmation' => '123', 'whatsapp_number' => 'call me',
        ])->assertRedirect('/updateInfo/' . $me . '/batch/' . $batch)
          ->assertSessionHasErrors(['email', 'password', 'whatsapp_number']);
        $this->assertNull(DB::table('students')->where('id', $me)->value('email'));

        $this->as($me)->get('/updateInfo/' . $me . '/nothing/' . $batch)->assertNotFound();
        $this->as($me)->get('/updateInfo/' . $me . '/batch/987654321')->assertNotFound();
    }
}
