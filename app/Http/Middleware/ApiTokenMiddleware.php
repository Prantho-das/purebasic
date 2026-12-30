<?php

namespace App\Http\Middleware;

use App\Student;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class ApiTokenMiddleware
{
    use ApiResponse;
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {

        // (an "api_test" switch used to skip this check: removed, it let anyone in)

       $token= $request->bearerToken();
        if(empty($token))
            return $this->respondWithError('invalid request',400);

        try {
            $plain = Crypt::decryptString($token);
        } catch (\Exception $e) {
            return $this->respondWithError('invalid request',400);
        }
        $is_valid_token = $plain !== '' ? Student::where('api_token', $plain)->first() : null;
        if(empty($is_valid_token))
            return $this->respondWithError('invalid request',400);

        return $next($request);
    }
}
