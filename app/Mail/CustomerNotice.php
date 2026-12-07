<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Short email to a customer or the team: a heading, a few paragraphs and an optional button. */
class CustomerNotice extends Mailable
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $lines,
        public ?string $buttonText = null,
        public ?string $buttonUrl = null,
        public ?string $unsubscribeUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.customer-notice');
    }
}
