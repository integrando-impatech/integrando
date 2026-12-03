<?php

namespace App\Http\Controllers\Accounts;

use App\Accounts\RemoveAccount;
use App\Lessons\RuleBroken;
use App\Models\User;
use App\Support\Flash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ManageAccountsController
{
    private const int RESULTS = 50;

    public function index(Request $request): Response
    {
        $search = trim($request->string('busca'));
        $accounts = $search === '' ? null : User::whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%')
            ->orderBy('name')->limit(self::RESULTS + 1)->get();

        return Inertia::render('Admin/Accounts', [
            'search' => $search,
            'accounts' => $accounts?->take(self::RESULTS)->map(fn (User $user) => [
                ...$user->only('id', 'name', 'email', 'phone', 'role', 'state', 'city'),
                ...$user->education(),
                'confirmed' => $user->isConfirmed(),
                'suspendedUntil' => $user->isSuspended() ? $user->suspended_until->toIso8601String() : null,
                'isSelf' => $user->is($request->user()),
            ]),
            'more' => $accounts?->count() > self::RESULTS,
        ]);
    }

    public function setPassword(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $password = $request->validate(['password' => PasswordController::PASSWORD], attributes: ['password' => 'senha'])['password'];
        $user->update(['password' => $password, 'email_verified_at' => $user->email_verified_at ?? now()]);
        Flash::success("A senha de {$user->name} foi alterada.");

        return back();
    }

    public function suspend(Request $request, int $id): RedirectResponse
    {
        $user = $this->anotherAccount($request, $id);
        $days = $request->validate(['days' => 'required|integer|between:1,3650'], attributes: ['days' => 'dias'])['days'];

        $user->update(['suspended_until' => now()->addDays((int) $days)]);
        $user->endSessions();
        Flash::success("A conta de {$user->name} está suspensa até {$user->suspended_until->format('d/m/Y, H\hi')}.");

        return back();
    }

    public function liftSuspension(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->update(['suspended_until' => null]);
        Flash::success("A conta de {$user->name} não está mais suspensa.");

        return back();
    }

    public function remove(Request $request, int $id, RemoveAccount $removeAccount): RedirectResponse
    {
        $user = $this->anotherAccount($request, $id);
        $request->merge(['email' => Str::lower($request->string('email'))])
            ->validate(['email' => ['required', Rule::in([$user->email])]], ['email' => 'Digite o e-mail desta conta para confirmar.']);

        try {
            $removeAccount->remove($user, $request->user());
        } catch (RuleBroken $refusal) {
            throw ValidationException::withMessages(['account' => $refusal->getMessage()]);
        }

        Flash::success("A conta de {$user->name} foi removida.");

        return back();
    }

    private function anotherAccount(Request $request, int $id): User
    {
        return $request->user()->id === $id
            ? throw new RuleBroken('Você não pode suspender nem remover a sua própria conta.')
            : User::findOrFail($id);
    }
}
