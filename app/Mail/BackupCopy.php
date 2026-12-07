<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Daily off-site copy of the database backup (requirements 19.4). */
class BackupCopy extends Mailable
{
    public function __construct(public string $path) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Website database backup '.now()->format('j M Y'));
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p style="font-family:Arial,sans-serif">The daily database backup is attached ('.basename($this->path).'). Keep this email: restore it in hPanel → Databases → phpMyAdmin → Import if ever needed.</p>');
    }

    public function attachments(): array
    {
        return [Attachment::fromPath($this->path)->as(basename($this->path))->withMime('application/gzip')];
    }
}
