<?php

namespace App\Mail;

use App\Models\Lead;
use App\Support\Settings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LeadReceived extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We received your enquiry '.$this->lead->reference.' — '.app(Settings::class)->get('site_name'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.lead-received', with: ['settings' => app(Settings::class)]);
    }
}
