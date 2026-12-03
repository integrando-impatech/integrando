<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Always derive the request scheme from APP_URL, so addresses, cookies and signed links use https
 * whenever APP_URL does.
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
