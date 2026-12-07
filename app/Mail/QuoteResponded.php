<?php

namespace App\Mail;

use App\Models\Quotation;
use App\Support\Money;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class QuoteResponded extends Mailable
{
    public function __construct(public Quotation $quotation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->quotation->customer_name} {$this->quotation->status} quotation {$this->quotation->number} (".Money::inr($this->quotation->total).')');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p style="font-family:Arial,sans-serif"><strong>'.e($this->quotation->customer_name).'</strong> '.e($this->quotation->status).' quotation <strong>'.e($this->quotation->number).'</strong> online.'
            .($this->quotation->response_note ? '<br>Note: '.e($this->quotation->response_note) : '')
            .'</p><p><a href="'.e(route('admin.quotations.show', $this->quotation)).'">Open the quotation</a></p>');
    }
}
