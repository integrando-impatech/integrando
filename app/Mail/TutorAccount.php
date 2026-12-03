<?php

namespace App\Mail;

use App\Models\User;

class TutorAccount extends AccessLinkEmail
{
    public function __construct(User $tutor, string $link)
    {
        parent::__construct(new Message(
            subject: 'Sua conta de tutor - Integrando',
            heading: 'Boas-vindas ao Integrando!',
            paragraphs: [
                "Olá, {$tutor->firstName()}. Criamos uma conta de tutor para você com este endereço.",
                'Escolha sua senha no botão abaixo. O link funciona por 7 dias e uma única vez. Depois disso, use "Esqueci minha senha" na página de login.',
            ],
            button: ['Escolher minha senha', $link],
        ));
    }
}
