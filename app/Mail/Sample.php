<?php

namespace App\Mail;

class Sample extends Notice
{
    public function __construct()
    {
        parent::__construct(new Message(
            subject: 'E-mail de teste - Integrando',
            heading: 'Este é um e-mail de teste',
            paragraphs: ['Se você recebeu esta mensagem, o envio de e-mails do site funciona.'],
            details: ['Enviado em' => now()->format('d/m/Y, H\hi')],
            button: ['Abrir o site', route('home')],
        ));
    }
}
