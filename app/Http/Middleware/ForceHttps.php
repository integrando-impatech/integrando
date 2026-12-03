<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The proxy of the server says that visitors use http, although they use https.
 * APP_URL is right, so it decides for every address, cookie and signed link.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Str::startsWith(config('app.url'), 'https://')) {
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}
