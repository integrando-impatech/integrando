<?php

namespace App\Mail;

class ResetPassword extends AccessLinkEmail
{
    protected function message(): Message
    {
        return new Message(
            subject: 'Escolha uma nova senha - Integrando',
            heading: 'Escolha uma nova senha',
            paragraphs: ['Alguém pediu uma nova senha para a sua conta. O link funciona por 1 hora e uma única vez.'],
            button: ['Escolher nova senha', $this->link],
            closing: 'Se não foi você, ignore este e-mail. Sua senha atual continua funcionando.',
        );
    }
}
