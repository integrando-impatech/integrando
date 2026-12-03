<?php

namespace App\Support;

use Inertia\Inertia;

/**
 * The message that the next page shows after an action.
 */
class Flash
{
    public static function success(string $text): void
    {
        Inertia::flash('message', ['type' => 'success', 'text' => $text]);
    }

    public static function error(string $text): void
    {
        Inertia::flash('message', ['type' => 'error', 'text' => $text]);
    }
}
