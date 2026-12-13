<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Verification logs are high volume; keep only the configured retention window.
Schedule::command('verification:prune')->daily()->onOneServer()->withoutOverlapping();

// Keep stored statuses truthful: expired memberships, agreements, offers, discounts and banners.
// Reads never depend on this (active() scopes check dates), so a missed run is harmless.
Schedule::command('records:expire')->hourly()->onOneServer()->withoutOverlapping();

Schedule::command('memberships:notify-expiring')->daily()->onOneServer()->withoutOverlapping();
