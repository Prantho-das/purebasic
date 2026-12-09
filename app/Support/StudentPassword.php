<?php

namespace App\Support;

use App\Student;
use Illuminate\Support\Facades\Hash;

/**
 * Student passwords.
 *
 * New and changed passwords are stored with bcrypt. Older accounts still hold an
 * unsalted MD5 hash; those keep working and are re-stored as bcrypt the next time
 * the student signs in with the right password. Nobody's password is reset.
 */
class StudentPassword
{
    public static function make($plain)
    {
        return Hash::make((string) $plain);
    }

    /** True if $plain matches the stored hash, whether bcrypt or legacy MD5. */
    public static function check($plain, $stored)
    {
        $plain = (string) $plain;
        $stored = (string) $stored;
        if ($plain === '' || $stored === '') {
            return false;
        }
        if (self::isLegacy($stored)) {
            return hash_equals(strtolower($stored), md5($plain));
        }

        return Hash::check($plain, $stored);
    }

    public static function isLegacy($stored)
    {
        return (bool) preg_match('/^[0-9a-f]{32}$/i', (string) $stored);
    }

    /**
     * Check a student's password; on success, re-store a legacy MD5 hash as bcrypt.
     * Only the password column of this one student is written.
     */
    public static function verify(Student $student, $plain)
    {
        if (!self::check($plain, $student->password)) {
            return false;
        }
        if (self::isLegacy($student->password) || Hash::needsRehash($student->password)) {
            $hash = self::make($plain);
            Student::where('id', $student->id)->update(['password' => $hash]);
            $student->password = $hash;
        }

        return true;
    }

    /** The first of $students whose password matches (several accounts may share a mobile number). */
    public static function firstMatching($students, $plain)
    {
        foreach ($students as $student) {
            if (self::verify($student, $plain)) {
                return $student;
            }
        }

        return null;
    }
}
