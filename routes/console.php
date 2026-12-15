<?php

use Illuminate\Support\Facades\Schedule;

// Jalankan scheduler: php artisan schedule:work (dev) atau cron "* * * * * php artisan schedule:run".
Schedule::command('orders:mark-no-show')->everyTenMinutes()->withoutOverlapping();
Schedule::command('orders:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
