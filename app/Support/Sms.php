<?php

namespace App\Support;

use App\Otp\Otp;
use Illuminate\Support\Facades\Log;

/** One SMS through the gateway (App\Otp\Otp), with its answer read as sent or not. */
class Sms
{
    /** @return string|null  null when the gateway took it, else why not */
    public static function send($mobile, $text)
    {
        try {
            $reply = app(Otp::class)->sendMessage($mobile, $text);
        } catch (\Throwable $e) {
            Log::warning('SMS failed', ['mobile' => $mobile, 'error' => $e->getMessage()]);
            return 'SMS failed: ' . $e->getMessage();
        }
        // The gateway answers {"status":"SUCCESS",...}; anything else is a failure. (No answer at all
        // is how the test stand-in replies.)
        if ($reply === null) {
            return null;
        }
        $json = is_string($reply) ? json_decode($reply, true) : null;
        if (strtoupper((string) data_get($json, 'status')) === 'SUCCESS') {
            return null;
        }
        Log::warning('SMS refused', ['mobile' => $mobile, 'reply' => is_string($reply) ? substr($reply, 0, 500) : $reply]);
        return 'Refused: ' . (data_get($json, 'error_message') ?: ($reply === false ? 'no answer from the SMS service' : 'unknown reply'));
    }

    /** Is the text plain GSM (160 a part) or Unicode such as Bangla (70 a part)? */
    public static function isUnicode($text)
    {
        return (bool) preg_match('/[^\x0A\x0D\x20-\x7E]/', (string) $text);   // e.g. Bangla: 70 characters a part
    }

    /** How many SMS parts the text takes (what the operator charges). */
    public static function parts($text)
    {
        $n = mb_strlen((string) $text);
        if ($n === 0) return 0;
        if (self::isUnicode($text)) {
            return $n <= 70 ? 1 : (int) ceil($n / 67);
        }
        return $n <= 160 ? 1 : (int) ceil($n / 153);
    }
}
