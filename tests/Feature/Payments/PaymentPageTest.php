<?php

namespace Tests\Feature\Payments;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** Payment step: /payment/{batch}. */
class PaymentPageTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function as($id)
    {
        return $this->withSession(['id' => $id, 'api_token' => DB::table('students')->where('id', $id)->value('api_token')]);
    }

    private function option($batch, $days, $fee, array $over = [])
    {
        return DB::table('batch_duration')->insertGetId($over + ['bd_batch_id' => $batch, 'bd_duration' => $days, 'bd_fee' => $fee, 'information' => '']);
    }

    public function test_one_package_is_chosen_for_the_student_and_priced_on_the_button()
    {
        $batch = $this->batch(['plan' => 'Zz Local Anesthesia']);
        $opt = $this->option($batch, 7, 500);
        $me = $this->student();
        $this->enrolment($me, $batch);

        $res = $this->as($me)->get('/payment/' . $batch)->assertOk()
            ->assertSee('Zz Local Anesthesia')->assertSee('7 days')->assertSee('Pay ৳500 with bKash')
            ->assertSee('value="' . $me . '_bdId_' . $opt . '_500"', false);
        $this->assertRegExp('#value="' . $me . '_bdId_' . $opt . '_500"[^>]*checked#s', $res->getContent());
    }

    public function test_several_packages_wait_for_a_choice_and_unpayable_ones_are_off()
    {
        $batch = $this->batch(['plan' => 'Zz batch']);
        $this->option($batch, 365, 6000, ['information' => 'Best value']);
        $this->option($batch, 30, 800);
        $free = $this->option($batch, 30, 0);
        $me = $this->student();
        $this->enrolment($me, $batch);

        $html = $this->as($me)->get('/payment/' . $batch)->assertOk()
            ->assertSee('1 year')->assertSee('1 month')->assertSee('Best value')->assertSee('Choose a package')
            ->getContent();
        $this->assertRegExp('#_bdId_' . $free . '_0"[^>]*disabled#s', $html);
        $this->assertNotRegExp('#<input type="radio" name="payerReference"[^>]*checked#s', $html);
    }

    public function test_no_packages_shows_contact_instead_of_an_empty_form()
    {
        $batch = $this->batch(['plan' => 'Zz batch']);
        $me = $this->student();
        $this->enrolment($me, $batch);
        $this->as($me)->get('/payment/' . $batch)->assertOk()
            ->assertSee('Online payment is not open for this course yet')->assertDontSee('bkash-create');
    }

    public function test_not_enrolled_goes_to_courses_and_latest_enrolment_is_used()
    {
        $batch = $this->batch(['plan' => 'Zz batch']);
        $this->option($batch, 7, 500);
        $me = $this->student();
        $this->as($me)->get('/payment/' . $batch)->assertRedirect('/batches');

        $this->enrolment($me, $batch, ['enroll_status' => 2]);   // an old, rejected attempt
        $this->enrolment($me, $batch, ['enroll_status' => 1, 'subscription_end' => now()->addDays(20)->toDateTimeString()]);
        $this->as($me)->get('/payment/' . $batch)->assertOk()->assertSee('You already have access until');
    }
}
