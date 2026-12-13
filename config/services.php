<?php

$appHost = parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST);
$loopbackHosts = ['localhost', '127.0.0.1', '::1'];
$defaultRecaptchaHosts = in_array($appHost === '[::1]' ? '::1' : $appHost, $loopbackHosts, true)
    ? implode(',', $loopbackHosts)
    : $appHost;
$recaptchaHosts = env('RECAPTCHA_ALLOWED_HOSTS') ?: $defaultRecaptchaHosts;

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        'maps_key' => env('GOOGLE_MAPS_API_KEY'),
    ],
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
        'allowed_hosts' => array_filter(array_map('trim', explode(',', strtolower((string) $recaptchaHosts)))),
    ],
    'smsapi' => [
        'url' => env('SMS_API_URL'),
        'token' => env('SMS_API_TOKEN'),
        'from' => env('SMS_FROM_FIELD'),
    ],
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-5.6-luna'),
    ],
];
