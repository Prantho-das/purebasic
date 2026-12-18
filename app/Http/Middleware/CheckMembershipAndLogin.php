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

        return $next($request);
    }
}
