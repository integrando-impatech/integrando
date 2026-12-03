<?php

namespace App\Accounts;

use App\Lessons\CancelLesson;
use App\Lessons\RuleBroken;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Removes an account and its personal data. The past lessons of a student stay without the student,
 * because the hours of the tutors depend on them.
 */
class RemoveAccount
{
    public function __construct(private CancelLesson $cancelLesson) {}

    public function remove(User $user, User $by): void
    {
        DB::transaction(function () use ($user, $by) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $slots = $user->slots()->lockForUpdate()->get();

            if ($slots->contains(fn ($slot) => $slot->ends_at <= now())) {
                throw new RuleBroken('Este tutor já tem horários que passaram, e as horas de extensão dele podem precisar de um certificado. Suspenda a conta em vez de removê-la.');
            }

            Lesson::upcoming()
                ->where(fn (Builder $lessons) => $lessons->whereBelongsTo($user, 'student')->orWhereIn('availability_slot_id', $slots->modelKeys()))
                ->get()->each(fn (Lesson $lesson) => $this->cancelLesson->cancel($lesson, $by));

            $user->lessons()->update(['note' => null]);
            Lesson::whereIn('availability_slot_id', $slots->modelKeys())->delete();
            $user->slots()->delete();
            $user->endSessions();
            $user->delete();
        }, attempts: 3);
    }
}
