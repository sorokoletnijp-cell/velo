<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Каждый час напоминаем пользователям, сколько времени осталось до возврата.
Schedule::command('rentals:notify-remaining')->hourly()->withoutOverlapping();
