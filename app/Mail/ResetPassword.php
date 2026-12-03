<?php

namespace App\Mail;

class ResetPassword extends AccessLinkEmail
{
    public function __construct(string $link)
    {
        parent::__construct(new Message(
            subject: 'Escolha uma nova senha - Integrando',
            heading: 'Escolha uma nova senha',
            paragraphs: ['Alguém pediu uma nova senha para a sua conta. O link funciona por 1 hora e uma única vez.'],
            button: ['Escolher nova senha', $link],
            closing: 'Se não foi você, ignore este e-mail. Sua senha atual continua funcionando.',
        ));
    }
}
