<?php

namespace Tests;

use App\Otp\Otp;

/** Stands in for the SMS gateway in every test: records the messages instead of sending them. */
class FakeSms extends Otp
{
    public $sent = [];

    public function otp($data)
    {
        $this->sent[] = ['otp', $data];
    }

    public function sendMessage($mobile, $message)
    {
        $this->sent[] = [$mobile, $message];
    }
}
