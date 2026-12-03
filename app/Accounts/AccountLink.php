<?php

namespace App\Accounts;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * A link in an email that gives access to one account, to confirm its address or to choose a
 * password.
 *
 * It depends on the password and the confirmation of the account. Using it changes one of them, so
 * the link works only once, and a new sign-up with the same address ends the old link.
 */
class AccountLink
{
    /** The root of the site comes from the settings, because a request can lie about it. */
    public static function to(string $route, User $user, CarbonInterface $until): string
    {
        return rtrim(config('app.url'), '/').URL::temporarySignedRoute($route, $until, [
            'conta' => $user->id,
            'versao' => self::version($user),
        ], absolute: false);
    }

    /** The account of the link that the request opened, or null when the link doesn't work. */
    public static function user(Request $request): ?User
    {
        if (! $request->hasValidRelativeSignature()) {
            return null;
        }

        $user = User::find($request->query('conta'));

        return $user && hash_equals(self::version($user), $request->query('versao')) ? $user : null;
    }

    /** @return 'valid'|'invalid'|null Null when the person opened the page without a link. */
    public static function state(Request $request): ?string
    {
        return match (true) {
            ! $request->query->has('signature') => null,
            self::user($request) !== null => 'valid',
            default => 'invalid',
        };
    }

    private static function version(User $user): string
    {
        return substr(hash_hmac('sha256', $user->password.$user->email_verified_at, config('app.key')), 0, 16);
    }
}
