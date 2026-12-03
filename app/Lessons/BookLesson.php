<?php

namespace App\Lessons;

use App\Enums\LessonRequestStatus;
use App\Mail\LessonBookedForStudent;
use App\Mail\LessonBookedForTutor;
use App\Mail\LessonRequestAccepted;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Topic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Books every lesson. It locks the student first and then the slot, so neither of them can get two
 * lessons at the same moment.
 */
class BookLesson
{
    public const int UPCOMING_LESSONS = 3;

    private const int DAYS_AHEAD = 2;

    /** A student books a time, and one of the free tutors gets the lesson at random. */
    public function atTime(User $student, Topic $topic, CarbonImmutable $startsAt, string $note): Lesson
    {
        return DB::transaction(function () use ($student, $topic, $startsAt, $note) {
            User::whereKey($student->id)->lockForUpdate()->first();

            if ($startsAt < self::firstDay()) {
                throw new RuleBroken('Escolha uma data com pelo menos 2 dias de antecedência.');
            }

            if ($student->lessons()->upcoming()->count() >= self::UPCOMING_LESSONS) {
                throw new RuleBroken('Você já tem 3 aulas marcadas, que é o limite. Depois de uma delas, ou se você cancelar uma, pode marcar outra.');
            }

            $candidates = AvailabilitySlot::free()->offering($topic)->where('starts_at', $startsAt)->inRandomOrder()->pluck('id');

            foreach ($candidates as $id) {
                if ($slot = $this->lockFreeSlot($id)) {
                    $lesson = $this->book($slot, $student, 'Você já tem outra aula neste horário.', [
                        'subject_id' => $topic->subject_id,
                        'topic_id' => $topic->id,
                        'note' => $note,
                    ]);

                    Mail::to($student->email)->queue(new LessonBookedForStudent($lesson));
                    Mail::to($slot->tutor->email)->queue(new LessonBookedForTutor($lesson));

                    return $lesson;
                }
            }

            throw new RuleBroken('Este horário acabou de ser ocupado. Escolha outro.');
        }, attempts: 3);
    }

    /** A tutor accepts a lesson request with one of their own slots. */
    public function forRequest(LessonRequest $request, User $tutor, int $slotId): Lesson
    {
        return DB::transaction(function () use ($request, $tutor, $slotId) {
            $request = LessonRequest::lockForUpdate()->find($request->id);

            if ($request?->status !== LessonRequestStatus::Pending) {
                throw new RuleBroken('Esta solicitação não está mais pendente. Outra pessoa a aceitou ou o aluno a cancelou.');
            }

            if (! $request->canBeAcceptedBy($tutor)) {
                throw new RuleBroken('Você não ensina este conteúdo.');
            }

            $student = User::lockForUpdate()->find($request->student_id);
            $slot = $this->lockFreeSlot($slotId);

            if (! $slot || $slot->tutor_id !== $tutor->id || $slot->starts_at < today()->addDay()) {
                throw new RuleBroken('Este horário não está mais livre. Escolha outro.');
            }

            $lesson = $this->book($slot, $student, 'O aluno já tem outra aula neste horário.', [
                'subject_id' => $request->subject_id,
                'topic_id' => $request->topic_id,
                'note' => $request->note,
                'lesson_request_id' => $request->id,
            ]);
            $request->update(['status' => LessonRequestStatus::Accepted]);

            Mail::to($student->email)->queue(new LessonRequestAccepted($lesson));
            Mail::to($tutor->email)->queue(new LessonBookedForTutor($lesson));

            return $lesson;
        }, attempts: 3);
    }

    /** The first day that a student can book. */
    public static function firstDay(): CarbonImmutable
    {
        return today()->addDays(self::DAYS_AHEAD);
    }

    private function lockFreeSlot(int $id): ?AvailabilitySlot
    {
        $slot = AvailabilitySlot::lockForUpdate()->find($id);

        return $slot?->isFree() ? $slot : null;
    }

    private function book(AvailabilitySlot $slot, User $student, string $conflict, array $fields): Lesson
    {
        if ($student->lessons()->active()->whereHas('slot', fn ($query) => $query->overlapping($slot))->exists()) {
            throw new RuleBroken($conflict);
        }

        return $slot->lessons()->create(['student_id' => $student->id, ...$fields]);
    }
}
