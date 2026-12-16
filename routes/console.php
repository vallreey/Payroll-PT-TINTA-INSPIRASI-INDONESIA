<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('leave:reset-annual-quotas')->yearlyOn(1, 1)->withoutOverlapping();
Schedule::command('app:backup-data')->daily()->withoutOverlapping();
Schedule::command('attendance:clean-old')->daily()->withoutOverlapping();
