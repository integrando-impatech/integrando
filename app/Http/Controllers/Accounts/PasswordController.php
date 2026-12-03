<?php

namespace App\Http\Controllers\Accounts;

use App\Accounts\AccountLink;
use App\Accounts\EmailLimit;
use App\Accounts\SendPasswordLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController
{
    public const string RULES = 'required|string|min:8|max:72|confirmed';

    public function forgot(): Response
    {
        return Inertia::render('ForgotPassword');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => 'required|email|max:200'])['email']);
        EmailLimit::count($email);
        SendPasswordLink::dispatch($email);

        Inertia::flash('message', [
            'type' => 'success',
            'text' => 'Se este endereço tem uma conta, ele recebe um link para escolher uma nova senha em alguns minutos.',
        ]);

        return redirect()->route('forgot-password');
    }

    public function choose(Request $request): Response
    {
        return Inertia::render('ResetPassword', [
            'link' => AccountLink::state($request),
            'email' => AccountLink::user($request)?->email,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $user = AccountLink::user($request);

        if (! $user) {
            return redirect()->to($request->fullUrl());
        }

        $password = $request->validate(['password' => self::RULES], attributes: ['password' => 'senha'])['password'];

        // Only the owner of the address receives the link, so using it also confirms the address.
        $user->update(['password' => $password, 'email_verified_at' => $user->email_verified_at ?? now()]);
        Inertia::flash('message', ['type' => 'success', 'text' => 'Senha alterada. Agora você já pode entrar.']);

        return redirect()->route('login');
    }
}
