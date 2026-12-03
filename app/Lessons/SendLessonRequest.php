<?php

namespace App\Lessons;

use App\Models\LessonRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SendLessonRequest
{
    public const int PENDING_PER_SUBJECT = 3;

    /** The lock on the student keeps two requests at the same moment inside the limit. */
    public function send(User $student, array $fields): LessonRequest
    {
        return DB::transaction(function () use ($student, $fields) {
            User::whereKey($student->id)->lockForUpdate()->first();

            if ($student->lessonRequests()->pending()->where('subject_id', $fields['subject_id'])->count() >= self::PENDING_PER_SUBJECT) {
                throw new RuleBroken('Você já tem 3 solicitações pendentes desta matéria, que é o limite. Cancele uma para enviar outra.');
            }

            return $student->lessonRequests()->create($fields);
        }, attempts: 3);
    }
}
