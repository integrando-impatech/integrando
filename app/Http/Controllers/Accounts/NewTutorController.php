<?php

namespace App\Http\Controllers\Accounts;

use App\Accounts\AccountLink;
use App\Enums\Role;
use App\Http\Requests\NewTutorRequest;
use App\Mail\TutorAccount;
use App\Models\User;
use App\Support\Flash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NewTutorController
{
    public function show(): Response
    {
        return Inertia::render('Admin/NewTutor');
    }

    public function create(NewTutorRequest $request): RedirectResponse
    {
        $tutor = DB::transaction(function () use ($request) {
            $tutor = User::create([
                ...$request->personalData(),
                'email' => $request->validated('email'),
                'role' => Role::Tutor,
                // Nobody knows this password. The tutor chooses one with the link.
                'password' => Str::random(40),
            ]);
            Mail::to($tutor->email)->queue(new TutorAccount($tutor, AccountLink::to('reset-password', $tutor, now()->addDays(7))));

            return $tutor;
        });
        Flash::success("Conta criada. {$tutor->name} recebe um e-mail para escolher a senha.");

        return back();
    }
}
