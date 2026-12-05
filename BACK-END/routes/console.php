<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('app:check-database', function () {
    DB::select('SELECT 1');
})->purpose('Check that the application can query its database');

Schedule::command('app:generate-planning-rounds')->dailyAt('00:00')->onOneServer()->withoutOverlapping();
Schedule::command('app:start-scheduled-maintenance')->dailyAt('00:00')->onOneServer()->withoutOverlapping();




