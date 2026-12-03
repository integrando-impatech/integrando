<?php

namespace App\Mail;

/**
 * The parts of an email. Every text is plain text, so nothing that a person typed can add HTML.
 */
final readonly class Message
{
    /**
     * @param  list<string>  $paragraphs
     * @param  array<string, string>  $details  Lines with a name and a value, such as the date of a lesson.
     * @param  array{0: string, 1: string}|null  $button  The text and the address.
     */
    public function __construct(
        public string $subject,
        public string $heading,
        public array $paragraphs,
        public array $details = [],
        public ?array $button = null,
        public ?string $closing = null,
    ) {}
}
