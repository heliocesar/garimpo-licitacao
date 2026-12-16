<?php

use Illuminate\Console\Scheduling\Schedule;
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

app()->afterResolving(Schedule::class, function (Schedule $schedule) {
    $jaAgendado = collect($schedule->events())->contains(function ($event) {
        return isset($event->command) && strpos($event->command, 'garimpo:pncp') !== false;
    });

    if (! $jaAgendado) {
        $schedule->command('garimpo:pncp')->twiceDaily(8, 14);
    }

    $alertaDocs = collect($schedule->events())->contains(function ($event) {
        return isset($event->command) && strpos($event->command, 'documentos:alertar-vencimentos') !== false;
    });

    if (! $alertaDocs) {
        $schedule->command('documentos:alertar-vencimentos')->dailyAt('08:30');
    }
});
