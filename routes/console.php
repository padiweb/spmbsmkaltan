<?php

use Illuminate\Support\Facades\Schedule;

// Satu-satunya cron yang diperlukan di hosting:
//   * * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('spmb:send-broadcast')->everyMinute()->withoutOverlapping(5)->runInBackground();
