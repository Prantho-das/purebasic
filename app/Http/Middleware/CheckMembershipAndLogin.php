<?php

namespace App\Http\Middleware;
use App\Paidmember;
use App\Student;
use Closure;
use Session;
// use Illuminate\Foundation\Http\Middleware\CheckMembershipAndLogin as Middleware;

class CheckMembershipAndLogin
{
    public function handle($request, Closure $next)
    {
    	// dump(!$request->session()->exists('id'));
    	// dump(!Paidmember::where('student_id',Session::get('id'))->where('is_approve',1)->first());
    	// dd(Paidmember::where('student_id',Session::get('id'))->where('is_approve',1)->first());

       // if (!$request->session()->exists('id') || !Paidmember::where('student_id',Session::get('id'))->where('is_approve',1)->first()) {
        if (!$request->session()->exists('id')) {
            // user value cannot be found in session
            \App\Support\StudentIntended::remember($request);   // back here after login
            return redirect('/student/login');
        }

        $student = Student::find($request->session()->get('id'));
        $token = (string) $request->session()->get('api_token');

        // A login token is only given after the SMS code is checked. No token, or a different one
        // (logged in elsewhere since), means this session is not logged in.
        if (!$student || $token === '' || empty($student->api_token) || !hash_equals((string) $student->api_token, $token))
        {
//            dd($student->api_token,$request->session()->get('api_token'));
            $request->session()->flush();
            \App\Support\StudentIntended::remember($request);
            return redirect('/student/login');
        }

        // One device per student: a device that was blocked, or replaced by another one, is signed out here.
        // A student signed in before this rule existed has no device yet: this one becomes theirs.
        // A request without the device cookie (the browser's first since the rule, often several at once)
        // only gets the cookie: checking each would register several keys for one browser and refuse it.
        // It is checked from its next request, which brings the cookie; a new login is always checked.
        if (!\App\Support\StudentDevice::presented($request)) {
            \App\Support\StudentDevice::key($request);
        } elseif ($refused = \App\Support\StudentDevice::check($student->id, $request)) {
            $request->session()->flush();
            return redirect('/student/login')->with('error', $refused);
        }

        return $next($request);
    }
}
