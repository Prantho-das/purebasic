<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** A message sent with the website's contact form (Admin → CMS → Messages). */
class Contactus extends Model
{
    const STATUS_NEW = 1;
    const STATUS_READ = 2;

    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'status'];

    public function isNew()
    {
        return (int) $this->status === self::STATUS_NEW;
    }

    /** wa.me link for a phone number, if it looks like one (local "01…" numbers get Bangladesh's +880). */
    public function whatsappUrl()
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if (strlen($digits) < 8) return null;
        if (strpos($digits, '0') === 0) $digits = '88' . $digits;
        return 'https://wa.me/' . $digits;
    }
}
