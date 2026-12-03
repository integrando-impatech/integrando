<?php

namespace App\Mail;

class ConfirmAddress extends AccessLinkEmail
{
    protected function message(): Message
    {
        return new Message(
            subject: 'Confirme seu e-mail - Integrando',
            heading: 'Boas-vindas ao Integrando!',
            paragraphs: [
                'Este é o começo de seu aprendizado!',
                'Confirme seu e-mail clicando no botão abaixo. O link funciona por 1 hora.',
            ],
            button: ['Confirmar meu e-mail', $this->link],
            closing: 'Caso não tenha tentado se cadastrar, ignore este e-mail.',
        );
    }
}
