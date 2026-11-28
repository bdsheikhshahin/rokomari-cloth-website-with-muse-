<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Agent B — scheduled jobs (see BUILD_SPEC.md Services section).
Schedule::command('steadfast:sync')->hourly();
Schedule::command('reservations:release-expired')->everyFiveMinutes();
