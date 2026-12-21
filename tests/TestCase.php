<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** Tests may only ever run against this schema (see docs/admin-audit/TESTING-STRATEGY.md). */
    const TEST_DATABASE = 'purebasic_test';

    protected function setUp()
    {
        parent::setUp();

        $connected = DB::connection()->getDatabaseName();
        if ($connected !== self::TEST_DATABASE) {
            fwrite(STDERR, "\nRefusing to run tests against database '{$connected}'. Expected '" . self::TEST_DATABASE . "'.\n");
            exit(1);
        }

        // No test may reach the real SMS gateway
        $this->app->instance(\App\Otp\Otp::class, new FakeSms);
    }
}
