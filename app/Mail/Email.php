<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The look and the sending of every email. An email extends AccessLinkEmail when it contains a
 * link that gives access to an account, and Notice when it doesn't.
 *
 * An email carries finished texts and no records, so it still leaves after an account is removed.
 */
abstract class Email extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> Seconds before each new try. */
    public array $backoff = [60, 300, 1800, 7200];

    public function __construct(protected Message $message) {}

    /** @return list<string> */
    abstract protected function hiddenCopy(): array;

    public function envelope(): Envelope
    {
        return new Envelope(bcc: $this->hiddenCopy(), subject: $this->message->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.html', text: 'emails.text', with: ['content' => $this->message]);
    }
}
