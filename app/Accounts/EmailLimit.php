<?php

namespace App\Accounts;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Limits the emails that a visitor can cause for one address. The limit is the same for an address
 * with an account and for one without.
 */
class EmailLimit
{
    private const int PER_MINUTE = 3;

    public static function count(string $email): void
    {
        $key = 'account-email:'.hash('sha256', $email);

        if (RateLimiter::hit($key, 60) > self::PER_MINUTE) {
            $seconds = max(1, RateLimiter::availableIn($key));

            throw ValidationException::withMessages([
                'email' => "Muitos pedidos para este e-mail. Espere {$seconds} segundos e tente de novo.",
            ]);
        }
    }
}
