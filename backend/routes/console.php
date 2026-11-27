<?php

use App\Support\CronStatus;
use Illuminate\Support\Facades\Schedule;

/*
| The schedule (B12, DEC-106). One cPanel cron line runs `schedule:run` every 5 minutes
| (DEPLOYMENT.md §2.8). Times are East Africa Time (Africa/Dar_es_Salaam). If cron isn't
| running, App\Support\Maintenance and the admin buttons take over.
*/
$eat = 'Africa/Dar_es_Salaam';

// Record each run, so the site knows cron works (Super admin > Email shows the last run)
Schedule::call(fn () => CronStatus::touch())->name('heartbeat')->everyMinute();

// Exchange rate from the Bank of Tanzania (DEC-021, DEC-096): 09:00, retry at 12:00 only if that failed
Schedule::command('rates:fetch')->dailyAt('09:00')->timezone($eat);
Schedule::command('rates:fetch --retry')->dailyAt('12:00')->timezone($eat);

// Rejected agent applications deleted 1 month after rejection (DEC-088)
Schedule::command('applications:clean')->dailyAt('03:00')->timezone($eat);
Schedule::command('brochures:clean')->dailyAt('03:15')->timezone($eat); // B16
Schedule::command('privacy:clean')->dailyAt('03:30')->timezone($eat); // B18: old enquiries, unconfirmed sign-ups

// Weekly tidy-up: expired password-reset links; failed-email records older than 30 days
Schedule::command('auth:clear-resets')->weeklyOn(0, '04:00')->timezone($eat);
Schedule::command('queue:prune-failed --hours=720')->weeklyOn(0, '04:10')->timezone($eat);

// Machine translations missing for switched-on languages (B9, DEC-107); off while English only
Schedule::command('translations:fill')->hourlyAt(20);

// Send queued emails (last, so the jobs above never wait behind it); failures retry about
// 1, 5 and 15 minutes later, then show under Super admin > Email > Failed emails
Schedule::command('queue:work --stop-when-empty --max-time=240 --tries=3')
    ->everyMinute()->withoutOverlapping(10);
