<?php

use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HideFromSearchEngines;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR);
        $middleware->prepend([ForceHttps::class, HideFromSearchEngines::class]);
        $middleware->web(append: [HandleInertiaRequests::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $error) {
            $status = $error->statusCode();
            $showsDetails = $status === 500 && config('app.debug');

            return in_array($status, [403, 404, 419, 429, 500, 503], true) && ! $showsDetails
                ? $error->render('Error', ['status' => $status])->withSharedData()
                : null;
        });
    })->create();
