<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    public function send(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:5000'],
            'g-recaptcha-response' => ['bail', 'required', 'string', 'max:4096'],
        ], [
            'g-recaptcha-response.*' => 'Zaznacz pole „Nie jestem robotem”.',
        ]);

        $this->verifyRecaptcha($validated['g-recaptcha-response']);

        Mail::send('emails.contact', [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'contactMessage' => $validated['message'],
        ], function ($mail) use ($validated) {
            $mail->to('biuro@wibest.pl')
                ->replyTo($validated['email'], $validated['name'])
                ->subject('Nowa wiadomość z formularza WIBEST');
        });

        return back()->with('success', 'Wiadomość została wysłana.');
    }

    private function verifyRecaptcha(string $token): void
    {
        $secret = config('services.recaptcha.secret_key');
        $unavailableMessage = 'Weryfikacja reCAPTCHA jest chwilowo niedostępna. Spróbuj ponownie lub napisz na biuro@wibest.pl.';

        if (blank($secret) || blank(config('services.recaptcha.site_key'))) {
            throw ValidationException::withMessages(['g-recaptcha-response' => $unavailableMessage]);
        }

        try {
            $verification = Http::asForm()->connectTimeout(3)->timeout(5)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            $verification = null;
        }

        if (! $verification?->successful()) {
            Log::warning('Contact reCAPTCHA verification request failed.', ['status' => $verification?->status()]);
            throw ValidationException::withMessages(['g-recaptcha-response' => $unavailableMessage]);
        }

        if ($verification->json('success') !== true || $verification->json('error-codes', []) !== []) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Zaznacz ponownie pole „Nie jestem robotem” i wyślij wiadomość.',
            ]);
        }

        $hostname = $verification->json('hostname');

        if (! is_string($hostname) || ! in_array(strtolower(trim($hostname, '[]')), config('services.recaptcha.allowed_hosts'), true)) {
            Log::warning('Contact reCAPTCHA returned a hostname outside the configured list.');
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'reCAPTCHA jest niedostępna pod tym adresem strony. Otwórz formularz pod właściwym adresem lub napisz na biuro@wibest.pl.',
            ]);
        }
    }
}
