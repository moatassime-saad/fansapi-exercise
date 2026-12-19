<?php

use Illuminate\Support\Facades\Schedule;

// Every minute, queue the profiles that are due for a refresh. Started with: php artisan schedule:work
Schedule::command('profiles:queue-due')->everyMinute()->withoutOverlapping();
