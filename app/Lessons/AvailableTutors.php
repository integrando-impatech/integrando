<?php

namespace App\Lessons;

use App\Models\AvailabilitySlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The tutors with a free slot that has not started.
 */
class AvailableTutors
{
    /**
     * How many tutors are available on each day, without their names.
     *
     * @return Collection<int, array{day: string, count: int}>
     */
    public static function byDay(?User $except = null): Collection
    {
        return self::slots()
            ->when($except, fn (Builder $slots) => $slots->whereNot('tutor_id', $except->id))
            ->selectRaw('date(starts_at) as day, count(distinct tutor_id) as tutors')
            ->groupBy('day')
            ->orderBy('day')
            ->toBase()->get()
            ->map(fn (object $row) => ['day' => $row->day, 'count' => $row->tutors]);
    }

    public static function count(): int
    {
        return self::slots()->distinct()->count('tutor_id');
    }

    private static function slots(): Builder
    {
        return AvailabilitySlot::free()->where('starts_at', '>', now())
            ->whereHas('tutor', fn (Builder $tutor) => $tutor->notSuspended());
    }
}
