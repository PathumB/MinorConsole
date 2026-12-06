<?php

use Illuminate\Support\Facades\Schedule;

// Maintenance jobs (run by the system cron entry: * * * * * php artisan schedule:run)
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('auth:clear-resets')->everyFifteenMinutes();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
