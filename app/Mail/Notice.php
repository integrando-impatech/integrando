<?php

namespace App\Mail;

/**
 * An email without an access link. The project mailbox receives a hidden copy.
 */
abstract class Notice extends Email
{
    protected function hiddenCopy(): array
    {
        return array_filter([config('integrando.mail_copy_to')]);
    }
}
