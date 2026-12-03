<?php

namespace App\Mail;

use App\Models\Lesson;

class LessonBookedForTutor extends Notice
{
    public function __construct(Lesson $lesson)
    {
        $student = $lesson->student;

        parent::__construct(new Message(
            subject: 'Nova aula marcada - Integrando',
            heading: 'Você tem uma nova aula',
            paragraphs: ["Olá, {$lesson->slot->tutor->firstName()}. Confira os detalhes da aula:"],
            details: array_filter([
                'Aluno' => $student->name,
                'Escolaridade' => $student->educationText(),
                ...$lesson->details(),
                'E-mail do aluno' => $student->email,
                'Telefone do aluno' => $student->phone,
                'Recado do aluno' => $lesson->note,
            ]),
            button: ['Ver minhas aulas', route('tutor')],
        ));
    }
}
