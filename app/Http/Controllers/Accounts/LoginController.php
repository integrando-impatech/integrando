<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Middleware\RefuseSuspended;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController
{
    private const int ATTEMPTS = 5;

    /** An unknown address takes as long as a wrong password. */
    private const string NO_PASSWORD = '$2y$12$3jn4XgDohluRZReZTO2AAu.x4Pi.x/wi8zTFDdrI0.0MTLD/ngqte';

    public function show(): Response
    {
        return Inertia::render('Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|string', 'password' => 'required|string']);

        $email = Str::lower($request->input('email'));
        $attempts = 'login:'.hash('sha256', $email.'|'.$request->ip());

        if (RateLimiter::hit($attempts, 60) > self::ATTEMPTS) {
            $seconds = max(1, RateLimiter::availableIn($attempts));
            $this->refuse("Muitas tentativas. Espere {$seconds} segundos e tente de novo.");
        }

        $user = User::findByEmail($email);

        if (! Hash::check($request->input('password'), $user?->password ?? self::NO_PASSWORD)) {
            $this->refuse('E-mail ou senha incorretos.');
        }

        RateLimiter::clear($attempts);

        if (! $user->isConfirmed()) {
            $this->refuse('Confirme seu e-mail antes de entrar. O link está na mensagem que enviamos para você.');
        }

        if ($user->isSuspended()) {
            $this->refuse(RefuseSuspended::message($user));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route($user->role->home()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The "back" button must not show the pages of this person to the next one.
        Inertia::clearHistory();

        return redirect()->route('home');
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
