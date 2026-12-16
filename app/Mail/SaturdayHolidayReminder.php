<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SaturdayHolidayReminder extends Mailable
{
    public function __construct(public Carbon $holiday, public bool $reminder)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reminder
            ? 'WIBEST – przypomnienie o odbiorze wolnego za święto w sobotę'
            : 'WIBEST – wolne za święto w sobotę');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.saturday-holiday-reminder');
    }
}
