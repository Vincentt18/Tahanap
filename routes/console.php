<?php

use App\Models\AdminAction;
use App\Services\FailedEmails;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:backup')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('listings:check-availability')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('notifications:prune')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [AdminAction::class]])->dailyAt('03:15')->withoutOverlapping();
Schedule::command('queue:prune-failed', ['--hours' => FailedEmails::KEEP_DAYS * 24])->dailyAt('03:30')->withoutOverlapping();
Schedule::command('visits:remind')->hourly()->between('6:55', '21:05')->withoutOverlapping();
Schedule::command('rooms:remind-openings')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('walking-routes:update')->everyTenMinutes()->withoutOverlapping();
Schedule::command('saved-searches:alert')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('photos:fingerprint')->hourly()->withoutOverlapping();
