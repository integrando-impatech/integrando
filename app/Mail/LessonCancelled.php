<?php

namespace App\Mail;

use App\Enums\Role;
use App\Models\Lesson;
use App\Models\User;

class LessonCancelled extends Notice
{
    public function __construct(Lesson $lesson, User $recipient, User $cancelledBy)
    {
        $forStudent = $recipient->role === Role::Student;
        $who = match ($cancelledBy->role) {
            Role::Student => 'O aluno cancelou',
            Role::Tutor => 'O tutor cancelou',
            Role::Admin => 'A administração do Integrando cancelou',
        };

        parent::__construct(new Message(
            subject: 'Aula cancelada - Integrando',
            heading: 'Uma aula foi cancelada',
            paragraphs: ["Olá, {$recipient->firstName()}. {$who} esta aula:"],
            details: [
                ...($forStudent ? ['Tutor' => $lesson->slot->tutor->name] : ['Aluno' => $lesson->student->name ?? 'Conta removida']),
                ...$lesson->details(),
            ],
            button: $forStudent ? ['Marcar outra aula', route('student')] : ['Ver meus horários', route('tutor')],
        ));
    }
}
