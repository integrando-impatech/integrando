<?php

namespace App\Mail;

use App\Models\Lesson;

class LessonBookedForStudent extends Notice
{
    public function __construct(Lesson $lesson)
    {
        parent::__construct(new Message(
            subject: 'Aula marcada - Integrando',
            heading: 'Sua aula está marcada',
            paragraphs: ["Olá, {$lesson->student->firstName()}. Confira os detalhes da sua aula:"],
            details: ['Tutor' => $lesson->slot->tutor->name, ...$lesson->details()],
            button: ['Ver minhas aulas', route('student')],
            closing: 'O link do Google Meet aparece na sua área 15 minutos antes do início. Você pode cancelar até 24 horas antes.',
        ));
    }
}
