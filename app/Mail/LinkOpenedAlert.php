<?php

namespace App\Mail;

use App\Models\TrackedLink;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LinkOpenedAlert extends Mailable
{
    public function __construct(public TrackedLink $link) {}

    public function envelope(): Envelope
    {
        $who = $this->link->customer?->name ?? 'Someone';

        return new Envelope(subject: "{$who} opened your link: {$this->link->label}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.link-opened');
    }
}
