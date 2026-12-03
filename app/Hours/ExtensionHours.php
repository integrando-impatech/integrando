<?php

namespace App\Hours;

use App\Enums\Role;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The official extension hours. Only slots that have ended count. A period includes its first day
 * and excludes its last one, and without a first day it begins with the project.
 *
 * - A lesson counts the full duration of its slot.
 * - An unused slot counts 25% of its duration in 2025 and 100% from 2026.
 * - A slot counts nothing when the tutor cancelled its last lesson, or when someone cancelled that
 *   lesson after it started. Otherwise a tutor would earn hours for a lesson that the tutor cancelled.
 */
class ExtensionHours
{
    /** @return Collection<int, array{id: int, name: string, email: string, lessons: int, unusedSlots: int, hours: float}> */
    public static function ofEveryTutor(?CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        $totals = self::totals(self::slots($from, $until))->keyBy('tutor_id');

        return User::where('role', Role::Tutor)->orderBy('name')->get(['id', 'name', 'email'])
            ->map(fn (User $tutor) => [...$tutor->only('id', 'name', 'email'), ...self::numbers($totals->get($tutor->id))])
            ->sortByDesc('hours')
            ->values();
    }

    /** @return array{lessons: int, unusedSlots: int, hours: float} */
    public static function of(User $tutor, ?CarbonImmutable $from, CarbonImmutable $until): array
    {
        return self::numbers(self::totals(self::slots($from, $until)->whereBelongsTo($tutor, 'tutor'))->first());
    }

    /**
     * Every slot behind the hours of a tutor, the last one first.
     *
     * @return Collection<int, array{id: int, startsAt: string, endsAt: string, state: string, hours: float}>
     */
    public static function slotsOf(User $tutor, ?CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        return self::counted(self::slots($from, $until)->whereBelongsTo($tutor, 'tutor'))->orderByDesc('starts_at')->get()
            ->map(fn (object $slot) => [
                'id' => $slot->id,
                'startsAt' => CarbonImmutable::parse($slot->starts_at)->toIso8601String(),
                'endsAt' => CarbonImmutable::parse($slot->ends_at)->toIso8601String(),
                'state' => $slot->state,
                'hours' => $slot->minutes / 60,
            ]);
    }

    private static function numbers(?object $total): array
    {
        return [
            'lessons' => (int) $total?->lessons,
            'unusedSlots' => (int) $total?->unused_slots,
            'hours' => $total?->minutes / 60,
        ];
    }

    private static function totals(Builder $slots): Collection
    {
        return DB::query()->fromSub(self::counted($slots), 'counted')->groupBy('tutor_id')
            ->selectRaw('tutor_id, sum(state = ?) as lessons, sum(state = ?) as unused_slots, sum(minutes) as minutes', [
                SlotState::Given->value, SlotState::Unused->value,
            ])->get();
    }

    /** Each slot with its state and the minutes that it counts. */
    private static function counted(Builder $slots): Query
    {
        $withState = DB::query()->fromSub($slots, 'slots')
            ->select('id', 'tutor_id', 'starts_at', 'ends_at')
            ->selectRaw('case
                when given then ?
                when last_cancelled_at >= starts_at or last_cancelled_by_id = tutor_id then ?
                else ?
            end as state', [SlotState::Given->value, SlotState::Cancelled->value, SlotState::Unused->value]);

        return DB::query()->fromSub($withState, 'with_state')
            ->select('id', 'tutor_id', 'starts_at', 'ends_at', 'state')
            ->selectRaw('timestampdiff(minute, starts_at, ends_at) * case
                when state = ? then 1
                when state = ? then 0
                when year(starts_at) < 2026 then 0.25
                else 1
            end as minutes', [SlotState::Given->value, SlotState::Cancelled->value]);
    }

    private static function slots(?CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        // With "order by id desc limit 1", MySQL sometimes reads all the lessons again for each slot.
        $lastLesson = Lesson::selectRaw('max(id)')->whereColumn('availability_slot_id', 'availability_slots.id');

        return AvailabilitySlot::leftJoin('lessons as last_lesson', fn (JoinClause $join) => $join->where('last_lesson.id', '=', $lastLesson))
            ->where('ends_at', '<=', now())
            ->where('starts_at', '<', $until)
            ->when($from, fn (Builder $slots) => $slots->where('starts_at', '>=', $from))
            ->select('availability_slots.id', 'tutor_id', 'starts_at', 'ends_at')
            ->addSelect('last_lesson.cancelled_at as last_cancelled_at', 'last_lesson.cancelled_by_id as last_cancelled_by_id')
            ->withExists('activeLesson as given');
    }
}
