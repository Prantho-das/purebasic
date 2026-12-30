<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Rate limits count per account (or per student in the URL), so students sharing one IP don't block each other. */
class PerAccountThrottleTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_code_attempts_for_one_student_do_not_block_another_on_the_same_ip()
    {
        Cache::flush();
        $a = $this->student(['otp' => '1234']);
        $b = $this->student(['otp' => '5678']);
        for ($i = 0; $i < 10; $i++) {
            $this->assertNotEquals(429, $this->post('/student/otp/verify/' . $a . '/login', ['otp' => '0000'])->getStatusCode());
        }
        $this->post('/student/otp/verify/' . $a . '/login', ['otp' => '0000'])->assertStatus(429);
        $this->assertNotEquals(429, $this->post('/student/otp/verify/' . $b . '/login', ['otp' => '0000'])->getStatusCode());
    }
}
