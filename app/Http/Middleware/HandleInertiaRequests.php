<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The data that every page receives. The types are in resources/js/types/pages.ts.
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn () => $request->hasSession() && $request->user()
                    ? ['firstName' => $request->user()->firstName(), 'role' => $request->user()->role]
                    : null,
            ],
        ];
    }
}
