<?php

namespace App\Http\Controllers\Accounts;

use App\Accounts\AccountLink;
use App\Accounts\EmailLimit;
use App\Accounts\SendConfirmationLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ConfirmEmailController
{
    /** The link opens a page with a button, because some mail programs open links by themselves. */
    public function show(Request $request): Response
    {
        return Inertia::render('ConfirmEmail', ['link' => AccountLink::state($request)]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = AccountLink::user($request);

        if (! $user) {
            return redirect()->to($request->fullUrl());
        }

        $user->update(['email_verified_at' => now()]);
        Inertia::flash('message', ['type' => 'success', 'text' => 'E-mail confirmado! Agora você já pode entrar.']);

        return redirect()->route('login');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => 'required|email|max:200'])['email']);
        EmailLimit::count($email);
        SendConfirmationLink::dispatch($email);

        Inertia::flash('message', [
            'type' => 'success',
            'text' => 'Se este endereço espera uma confirmação, ele recebe um novo e-mail em alguns minutos.',
        ]);

        return redirect()->route('confirm-email');
    }
}
