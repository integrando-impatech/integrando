<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => Log::channel('schedule')->info('The scheduled task ran.'))->everyMinute();

// Send the emails that wait in the queue.
Schedule::command('queue:work --stop-when-empty --sleep=0 --max-time=50')->everyMinute()->withoutOverlapping(10);
