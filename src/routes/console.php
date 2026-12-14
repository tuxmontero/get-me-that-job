<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('gmtj:periods:close')->hourly();
Schedule::command('gmtj:remind')->hourly();
Schedule::command('backup:run')->dailyAt('03:30');
Schedule::command('backup:clean')->weeklyOn(1, '04:00');
