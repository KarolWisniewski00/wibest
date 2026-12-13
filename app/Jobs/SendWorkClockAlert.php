<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendWorkClockAlert implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = 60;

    public function __construct(public array $details)
    {
    }

    public function handle(): void
    {
        $lines = [];
        foreach ($this->details as $label => $value) {
            $lines[] = "$label: $value";
        }

        Mail::raw(implode("\n", $lines), fn ($mail) => $mail
            ->to('biuro@wibest.pl')
            ->subject('WIBEST RCP – ' . $this->details['Kod']));
    }
}
