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

    /** The browser's device cookie (one device per student). Tests may change it to act as another device. */
    protected $deviceKey = 'TestDevice000000000000000000000000000000';

    /**
     * Every request carries the device cookie, as a browser would: the 5.7 test client keeps no cookies.
     * The value is encrypted like the EncryptCookies middleware expects.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $name = \App\Support\StudentDevice::COOKIE;
        if ($this->deviceKey !== null && !array_key_exists($name, $cookies)) {
            $cookies[$name] = app('encrypter')->encrypt($this->deviceKey, \Illuminate\Cookie\Middleware\EncryptCookies::serialized($name));
        }
        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
