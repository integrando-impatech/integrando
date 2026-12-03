<?php

namespace App\Mail;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;

/**
 * An email with a link that gives access to an account. Nobody else receives a copy, and the
 * queue stores it encrypted.
 */
abstract class AccessLinkEmail extends Email implements ShouldBeEncrypted
{
    public function __construct(protected string $link) {}

    protected function hiddenCopy(): array
    {
        return [];
    }
}
