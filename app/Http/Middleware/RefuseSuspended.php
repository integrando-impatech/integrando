<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A suspension ends the open sessions of the person at once.
 */
class RefuseSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isSuspended()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();

        return redirect()->route('login')->withErrors(['email' => self::message($user)]);
    }

    public static function message(User $user): string
    {
        return 'Sua conta está suspensa até '.$user->suspended_until->format('d/m/Y, H\hi')
            .'. Se precisar de ajuda, escreva para '.config('integrando.contact').'.';
    }
}
