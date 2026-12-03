<?php

namespace App\Lessons;

use App\Enums\Role;
use App\Mail\LessonCancelled;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Cancels every lesson. The slot opens again at once, because a slot is free when it has no active
 * lesson.
 */
class CancelLesson
{
    private const int HOURS_AHEAD = 24;

    /** A second cancel of the same lesson changes nothing and sends nothing. */
    public function cancel(Lesson $lesson, User $by): void
    {
        DB::transaction(function () use ($lesson, $by) {
            $lesson = Lesson::lockForUpdate()->find($lesson->id);

            if ($lesson === null || $lesson->cancelled_at !== null) {
                return;
            }

            if (! self::isAllowed($lesson, $by)) {
                throw new RuleBroken('Só é possível cancelar até 24 horas antes do início. Para outros casos, escreva para '.config('integrando.contact').'.');
            }

            $lesson->update(['cancelled_at' => now(), 'cancelled_by_id' => $by->id]);

            foreach (array_filter([$lesson->student, $lesson->slot->tutor]) as $person) {
                if (! $person->is($by)) {
                    Mail::to($person->email)->queue(new LessonCancelled($lesson, $person, $by));
                }
            }
        }, attempts: 3);
    }

    /** An admin can cancel at any time. The student and the tutor can until 24 hours before the start. */
    public static function isAllowed(Lesson $lesson, User $by): bool
    {
        return $by->role === Role::Admin || now() <= $lesson->slot->starts_at->subHours(self::HOURS_AHEAD);
    }
}
