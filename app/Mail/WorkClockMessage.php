<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WorkClockMessage extends Mailable
{
    public function __construct(
        private string $mailSubject,
        public string $category,
        public string $heading,
        public string $summary,
        public array $details,
        public array $device = [],
        public ?string $dashboardUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.work-clock', text: 'emails.work-clock-text');
    }
}
