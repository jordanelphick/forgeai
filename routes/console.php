<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ops:health-check')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('ops:backup-snapshot')->dailyAt('02:15')->withoutOverlapping();
Schedule::command('ops:verify-backup-restore')->dailyAt('02:45')->withoutOverlapping();
