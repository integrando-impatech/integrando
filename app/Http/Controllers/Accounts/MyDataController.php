<?php

namespace App\Http\Controllers\Accounts;

use App\Enums\Role;
use App\Http\Requests\MyDataRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyDataController
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('MyData', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'state' => $user->state,
                'city' => $user->city,
                ...$user->education(),
            ],
            'lessonNumbers' => $user->role === Role::Student ? $this->lessonNumbers($user) : null,
        ]);
    }

    public function update(MyDataRequest $request): RedirectResponse
    {
        $request->user()->update($request->personalData());
        Inertia::flash('message', ['type' => 'success', 'text' => 'Seus dados foram salvos.']);

        return back();
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $password = $request->validate(
            ['current_password' => 'required|current_password', 'password' => PasswordController::RULES],
            attributes: ['current_password' => 'senha atual', 'password' => 'nova senha'],
        )['password'];

        $request->user()->update(['password' => $password]);
        Inertia::flash('message', ['type' => 'success', 'text' => 'Sua senha foi alterada.']);

        return back();
    }

    /** @return array{lessons: int, subjects: int} */
    private function lessonNumbers(User $student): array
    {
        return [
            'lessons' => $student->lessons()->given()->count(),
            'subjects' => $student->lessons()->given()->distinct()->count('subject_id'),
        ];
    }
}
