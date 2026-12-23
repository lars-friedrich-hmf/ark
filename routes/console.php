<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Only does something for archives an administrator marked for automatic updates.
Schedule::command('ark:update-archives')->dailyAt('04:15')->withoutOverlapping();

// Reads the text of PDF documents in new or updated archives. Does nothing once all are read.
Schedule::command('ark:index-documents')->hourlyAt(25)->withoutOverlapping();

// A consistent copy of database and key. The last seven stay.
Schedule::command('ark:backup')->dailyAt('03:40')->withoutOverlapping();
