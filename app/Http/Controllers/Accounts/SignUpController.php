<?php

namespace App\Http\Controllers\Accounts;

use App\Accounts\EmailLimit;
use App\Accounts\SendConfirmationLink;
use App\Enums\Role;
use App\Http\Requests\SignUpRequest;
use App\Models\ReferralLink;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SignUpController
{
    public function show(Request $request): Response
    {
        return Inertia::render('SignUp', [
            'referralCode' => (string) $request->string('af_link')->trim() ?: null,
            'sentTo' => $request->session()->get('sentTo'),
        ]);
    }

    public function signUp(SignUpRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        EmailLimit::count($email);

        DB::transaction(function () use ($request, $email) {
            $existing = User::where('email', $email)->lockForUpdate()->first();

            // Nobody can block an address by using it without a confirmation. An admin created the
            // accounts of tutors, so those stay.
            if ($existing && ($existing->isConfirmed() || $existing->role !== Role::Student)) {
                throw ValidationException::withMessages(['email' => 'Este e-mail já tem uma conta.']);
            }

            User::updateOrCreate(['email' => $email], [
                ...$request->personalData(),
                'password' => $request->validated('password'),
                'role' => Role::Student,
                'referred_by_id' => ReferralLink::firstWhere('code', $request->validated('referral_code'))?->tutor_id,
            ]);

            SendConfirmationLink::dispatch($email);
        });

        return redirect()->route('sign-up')->with('sentTo', $email);
    }
}
