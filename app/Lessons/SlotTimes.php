<?php

namespace App\Lessons;

use Carbon\CarbonImmutable;

/**
 * The fixed times at which a tutor can open a slot.
 */
class SlotTimes
{
    public const array STARTS = ['07:00', '08:30', '10:00', '11:30', '13:00', '14:30', '16:00', '17:30', '19:00', '20:30', '22:00'];

    private const int MINUTES = 60;

    private const int FIRST_DAY = 3;

    private const int LAST_DAY = 21;

    public static function endOf(CarbonImmutable $startsAt): CarbonImmutable
    {
        return $startsAt->addMinutes(self::MINUTES);
    }

    public static function firstDay(): CarbonImmutable
    {
        return today()->addDays(self::FIRST_DAY);
    }

    public static function lastDay(): CarbonImmutable
    {
        return today()->addDays(self::LAST_DAY);
    }
}
