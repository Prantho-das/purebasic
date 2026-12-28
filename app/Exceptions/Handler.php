<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Exception  $exception
     * @return void
     */
    public function report(Exception $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Exception  $exception
     * @return \Illuminate\Http\Response
     */
    public function render($request, Exception $exception)
    {
        // A form bigger than PHP's post_max_size arrives empty: send the admin back with a message
        // instead of the bare error page (e.g. a large HTML file on Static pages).
        if ($exception instanceof PostTooLargeException && $request->is('admin/*') && !$request->expectsJson()) {
            $limit = \App\Support\StaticPages::sizeText(\App\Support\StaticPages::iniBytes(ini_get('post_max_size')));
            return redirect()->back()->withErrors(['upload' => 'That was too big for this server (it takes up to ' . $limit
                . ' at once, PHP post_max_size). Nothing was saved. Use a smaller file, or raise that limit on the server.']);
        }
        return parent::render($request, $exception);
    }
}
