<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactRecaptchaTest extends TestCase
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    private const MESSAGE = [
        'name' => 'Jan Kowalski',
        'email' => 'jan@example.com',
        'message' => 'Proszę o kontakt.',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.recaptcha.site_key' => 'public-test-key',
            'services.recaptcha.secret_key' => 'private-test-key',
            'services.recaptcha.allowed_hosts' => ['localhost', 'wibest.pl'],
            'mail.default' => 'array',
        ]);

        Http::preventStrayRequests();
    }

    public function test_contact_page_exposes_only_the_public_key(): void
    {
        $this->withoutVite();

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('data-sitekey="public-test-key"', false)
            ->assertSee('https://www.google.com/recaptcha/api.js?hl=pl')
            ->assertDontSee('private-test-key');
    }

    public function test_message_is_sent_after_successful_verification(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true, 'hostname' => 'wibest.pl'])]);

        $this->from(route('contact'))
            ->post(route('contact.send'), self::MESSAGE + ['g-recaptcha-response' => 'valid-token'])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === self::VERIFY_URL
            && $request->data() === ['secret' => 'private-test-key', 'response' => 'valid-token']);
        $this->assertCount(1, Mail::getSymfonyTransport()->messages());
    }

    public function test_token_from_another_hostname_is_rejected_even_when_google_accepts_it(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true, 'hostname' => 'other.example.com'])]);

        $this->from(route('contact'))
            ->post(route('contact.send'), self::MESSAGE + ['g-recaptcha-response' => 'token'])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['g-recaptcha-response' => 'reCAPTCHA jest niedostępna pod tym adresem strony. Otwórz formularz pod właściwym adresem lub napisz na biuro@wibest.pl.']);

        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }

    public function test_message_without_a_token_is_rejected(): void
    {
        Http::fake([]);

        $this->from(route('contact'))
            ->post(route('contact.send'), self::MESSAGE)
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['g-recaptcha-response' => 'Zaznacz pole „Nie jestem robotem”.']);

        Http::assertNothingSent();
        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }

    public function test_rejected_token_preserves_the_message_for_another_attempt(): void
    {
        Http::fake([self::VERIFY_URL => Http::response([
            'success' => false,
            'error-codes' => ['timeout-or-duplicate'],
        ])]);

        $this->from(route('contact'))
            ->post(route('contact.send'), self::MESSAGE + ['g-recaptcha-response' => 'expired-token'])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('g-recaptcha-response')
            ->assertSessionHasInput('message', self::MESSAGE['message'])
            ->assertSessionMissing('_old_input.g-recaptcha-response');

        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }

    public function test_connection_failure_blocks_sending(): void
    {
        Http::fake([self::VERIFY_URL => fn () => throw new ConnectionException]);

        $this->from(route('contact'))
            ->post(route('contact.send'), self::MESSAGE + ['g-recaptcha-response' => 'token'])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('g-recaptcha-response');

        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }

    public function test_missing_secret_blocks_sending_and_offers_email_contact(): void
    {
        config(['services.recaptcha.secret_key' => null]);
        Http::fake([]);
        $this->withoutVite();

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Formularz jest chwilowo niedostępny.')
            ->assertSee('type="submit" disabled', false)
            ->assertDontSee('https://www.google.com/recaptcha/api.js');

        $this->from(route('contact'))
            ->post(route('contact.send'), self::MESSAGE + ['g-recaptcha-response' => 'token'])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('g-recaptcha-response');

        Http::assertNothingSent();
        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }
}
