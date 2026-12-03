<?php

use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HideFromSearchEngines;
use App\Http\Middleware\RefuseSuspended;
use App\Http\Middleware\RequireRole;
use App\Lessons\RuleBroken;
use App\Support\Flash;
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
        $middleware->authenticateSessions();
        $middleware->web(append: [RefuseSuspended::class, HandleInertiaRequests::class]);
        $middleware->alias(['role' => RequireRole::class]);
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->role->home()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(RuleBroken::class);
        $exceptions->render(function (RuleBroken $refusal) {
            Flash::error($refusal->getMessage());

            return back();
        });

        Inertia::handleExceptionsUsing(function (ExceptionResponse $error) {
            $status = $error->statusCode();
            $showsDetails = $status === 500 && config('app.debug');

            return in_array($status, [403, 404, 419, 429, 500, 503], true) && ! $showsDetails
                ? $error->render('Error', ['status' => $status])->withSharedData()
                : null;
        });
    })->create();
