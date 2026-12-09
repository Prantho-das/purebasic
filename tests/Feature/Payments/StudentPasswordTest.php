<?php

namespace Tests\Feature\Payments;

use App\Support\StudentPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

class StudentPasswordTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function password($id)
    {
        return DB::table('students')->where('id', $id)->value('password');
    }

    public function test_a_legacy_md5_password_still_signs_in_and_is_upgraded_to_bcrypt()
    {
        Mail::fake();
        $s = $this->student(['email' => 'old@example.test', 'password' => md5('secret1')]);

        $this->post('/student/login', ['email' => 'old@example.test', 'password' => 'wrong-one'])
            ->assertSessionHas('error', 'Invalid password, please try again');
        $this->assertSame(md5('secret1'), $this->password($s), 'a wrong password changes nothing');

        $this->post('/student/login', ['email' => 'old@example.test', 'password' => 'secret1'])
            ->assertRedirect('/student/otp/' . $s . '/login');
        $stored = $this->password($s);
        $this->assertStringStartsWith('$2y$', $stored);
        $this->assertTrue(Hash::check('secret1', $stored));

        // and the upgraded password keeps working
        $this->post('/student/login', ['email' => 'old@example.test', 'password' => 'secret1'])
            ->assertRedirect('/student/otp/' . $s . '/login');
        $this->post('/student/login', ['email' => 'old@example.test', 'password' => 'wrong-one'])
            ->assertSessionHas('error', 'Invalid password, please try again');
    }

    public function test_the_helper()
    {
        $this->assertTrue(StudentPassword::check('abc123', md5('abc123')));
        $this->assertTrue(StudentPassword::check('abc123', strtoupper(md5('abc123'))));
        $this->assertFalse(StudentPassword::check('abc124', md5('abc123')));
        $this->assertTrue(StudentPassword::check('abc123', StudentPassword::make('abc123')));
        $this->assertFalse(StudentPassword::check('', md5('')));
        $this->assertFalse(StudentPassword::check('abc123', null));
        $this->assertFalse(StudentPassword::check('abc123', ''));
        $this->assertTrue(StudentPassword::isLegacy(md5('x')));
        $this->assertFalse(StudentPassword::isLegacy(Hash::make('x')));
    }
}
