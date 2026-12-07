<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class FollowUpDigest extends Mailable
{
    public function __construct(public User $user, public Collection $followUps) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->followUps->count().' follow-ups due — '.now()->format('d M'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.follow-ups');
    }
}
