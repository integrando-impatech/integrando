<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;

/**
 * The emails that left the site.
 */
trait Mailbox
{
    /**
     * Runs the queue and gives the emails that nobody read yet, in the order in which they left.
     *
     * @return list<Email>
     */
    protected function newEmails(): array
    {
        $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        $transport = Mail::mailer()->getSymfonyTransport();
        $emails = $transport->messages()->map(fn (SentMessage $message) => $message->getOriginalMessage())->all();
        $transport->flush();

        return $emails;
    }

    /** Reads the only new email, which must be for this address. */
    protected function newEmailTo(string $address): Email
    {
        $emails = $this->newEmails();

        $this->assertSame([$address], array_map($this->recipient(...), $emails));

        return $emails[0];
    }

    protected function recipient(Email $email): string
    {
        return $email->getTo()[0]->getAddress();
    }

    protected function assertEmailSays(Email $email, string ...$texts): void
    {
        foreach ($texts as $text) {
            $this->assertStringContainsString($text, $email->getTextBody());
        }
    }

    /** The address of the button. */
    protected function linkIn(Email $email): string
    {
        preg_match('/: (https?:\S+)/', $email->getTextBody(), $matches);

        return $matches[1];
    }
}
