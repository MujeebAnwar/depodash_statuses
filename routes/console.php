<?php

use Illuminate\Support\Facades\Schedule;

// Run every minute from cron: php artisan schedule:run
Schedule::command('status:check')->everyMinute()->withoutOverlapping();
Schedule::command('status:events')->everyTenMinutes()->withoutOverlapping();
