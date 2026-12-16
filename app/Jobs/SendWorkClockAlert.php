<?php

namespace App\Jobs;

use App\Mail\WorkClockMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;

class SendWorkClockAlert implements ShouldQueue
{
    use Queueable;

    public const DEVICE_FIELDS = ['Typ urządzenia', 'System', 'Przeglądarka lub klient'];

    public $tries = 3;

    public $backoff = 60;

    public function __construct(public array $details)
    {
    }

    public function handle(): void
    {
        Mail::to('biuro@wibest.pl')->send(new WorkClockMessage(
            mailSubject: 'WIBEST RCP – ' . $this->details['Kod'],
            category: 'Alert techniczny',
            heading: 'Zgłoszenie zegara pracy',
            summary: $this->details['Opis'],
            details: Arr::except($this->details, [...self::DEVICE_FIELDS, 'Opis']),
            device: Arr::only($this->details, self::DEVICE_FIELDS),
        ));
    }
}
