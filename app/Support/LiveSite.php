<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Whether people use this site for real. The switch marks it, and from then on no command may
 * replace the data.
 */
class LiveSite
{
    private const string MARKER = 'live';

    public static function isLive(): bool
    {
        return Storage::disk('local')->exists(self::MARKER);
    }

    public static function mark(): void
    {
        Storage::disk('local')->put(self::MARKER, now()->toIso8601String());
    }
}
