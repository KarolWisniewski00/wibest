<?php

use App\Services\WorkClockAutoStop;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rcp:auto-stop', function (WorkClockAutoStop $autoStop) {
    return $autoStop->sweep() ? 0 : 1;
})->purpose('Zamyka sesje RCP po osiągnięciu limitu i wysyła powiadomienia');
