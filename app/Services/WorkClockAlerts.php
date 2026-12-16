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
        ] + $this->deviceDetails($request), fn ($value) => $value !== null && $value !== ''));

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

    private function deviceDetails(Request $request): array
    {
        // Use the ordinary User-Agent header and retain only coarse, known values.
        $agent = substr($request->userAgent() ?? '', 0, 512);
        $system = match (true) {
            preg_match('/iPhone|iPad|iPod/i', $agent) === 1 => 'iOS / iPadOS',
            stripos($agent, 'Android') !== false => 'Android',
            stripos($agent, 'CrOS') !== false => 'ChromeOS',
            stripos($agent, 'Windows') !== false => 'Windows',
            stripos($agent, 'Macintosh') !== false => 'macOS',
            stripos($agent, 'Linux') !== false => 'Linux',
            default => null,
        };
        $type = match (true) {
            stripos($agent, 'iPad') !== false => 'Tablet',
            preg_match('/Mobile|iPhone|iPod/i', $agent) === 1 => 'Telefon',
            $system === 'Android' => 'Urządzenie mobilne',
            in_array($system, ['ChromeOS', 'Windows', 'macOS', 'Linux'], true) => 'Komputer',
            default => null,
        };
        $client = null;
        foreach ([
            'EdgiOS|EdgA|Edg|Edge' => 'Edge',
            'OPR|OPiOS' => 'Opera',
            'SamsungBrowser' => 'Samsung Internet',
            'Firefox|FxiOS' => 'Firefox',
            'Chrome|CriOS|Chromium' => 'Chrome / Chromium',
            'Dart' => 'Aplikacja (Dart)',
        ] as $token => $name) {
            if (preg_match('~(?:^|[ (;])(?:' . $token . ')/(\d{1,4})\b~i', $agent, $match)) {
                $client = $name . ' ' . $match[1];
                break;
            }
        }
        if ($client === null && in_array($system, ['iOS / iPadOS', 'macOS'], true)
            && preg_match('~Version/(\d{1,4})\b.* Safari/~i', $agent, $match)) {
            $client = 'Safari ' . $match[1];
        }

        return [
            'Typ urządzenia' => $type,
            'System' => $system,
            'Przeglądarka lub klient' => $client,
        ];
    }
}
