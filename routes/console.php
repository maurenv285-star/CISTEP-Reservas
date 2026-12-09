<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Libera automáticamente los horarios vencidos (requiere `php artisan schedule:work`
// o el cron de Laravel; además el sistema los revisa al abrir reservas/calendario).
\Illuminate\Support\Facades\Schedule::command('reservations:expire')->everyMinute();
