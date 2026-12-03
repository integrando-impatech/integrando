<?php

namespace App\Mail;

use App\Models\Lesson;

class LessonRequestAccepted extends Notice
{
    public function __construct(Lesson $lesson)
    {
        $tutor = $lesson->slot->tutor;

        parent::__construct(new Message(
            subject: 'Sua solicitação de aula foi aceita - Integrando',
            heading: 'Sua solicitação foi aceita',
            paragraphs: ["Olá, {$lesson->student->firstName()}. Um tutor aceitou a sua solicitação, e a aula já está marcada:"],
            details: array_filter([
                'Tutor' => $tutor->name,
                ...$lesson->details(),
                'Google Meet' => $tutor->meet_link,
            ]),
            button: ['Ver minhas aulas', route('student')],
            closing: 'Você pode cancelar até 24 horas antes do início.',
        ));
    }
}
