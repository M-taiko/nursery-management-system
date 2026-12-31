<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The month's invoices are issued on its first day, in every nursery at once. The run is idempotent
// (a child already billed for the period is skipped), so a missed month can be caught up with
// `php artisan schedule:run` or `fees:generate-monthly --month=YYYY-MM`. 06:00 is the nurseries' own clock (APP_TIMEZONE).
Schedule::command('fees:generate-monthly')->monthlyOn(1, '06:00')->withoutOverlapping()->onOneServer();
