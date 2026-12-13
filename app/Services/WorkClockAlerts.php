<?php

namespace App\Services;

use App\Jobs\SendWorkClockAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Throwable;

class WorkClockAlerts
{
    public const BROWSER_CODES = [
        'realtime_disconnected',
        'slow_response',
        'response_timeout',
        'network_error',
        'unexpected_response',
    ];

    public function report(
        Request $request,
        string $action,
        string $code,
        string $message,
        ?int $workSessionId = null,
        ?Throwable $exception = null,
        ?string $clockRequestId = null,
    ): void {
        $job = new SendWorkClockAlert(array_filter([
            'Kod' => $code,
            'Opis' => $message,
            'Operacja' => $action,
            'Identyfikator użytkownika' => $request->user()?->id,
            'Identyfikator firmy' => $request->user()?->company_id,
            'Identyfikator sesji RCP' => $workSessionId,
            'Identyfikator żądania' => $clockRequestId ?? $request->attributes->get('request_id'),
            'Typ wyjątku' => $exception ? $exception::class : null,
            'Kod wyjątku' => $exception?->getCode(),
            'Czas' => now()->toIso8601String(),
        ], fn ($value) => $value !== null && $value !== ''));

        // Kolejkowanie i awaryjna wysyłka odbywają się po odpowiedzi zegara.
        app()->terminating(function () use ($job) {
            try {
                Bus::dispatch($job);
            } catch (Throwable $exception) {
                Log::warning('Work clock alert queue failed', [
                    'clock_code' => $job->details['Kod'],
                    'exception_class' => $exception::class,
                ]);

                if (config('queue.default') !== 'sync') {
                    try {
                        $job->handle();

                        return;
                    } catch (Throwable $mailException) {
                        $exception = $mailException;
                    }
                }

                Log::error('Work clock alert delivery failed', [
                    'clock_alert' => $job->details,
                    'exception_class' => $exception::class,
                ]);
            }
        });
    }
}
