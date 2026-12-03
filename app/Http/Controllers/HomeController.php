<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class HomeController
{
    public function home(): Response
    {
        return Inertia::render('Home', [
            'studentCount' => User::where('role', Role::Student)->confirmed()->count(),
        ]);
    }

    public function timeline(): Response
    {
        return Inertia::render('Timeline');
    }
}
