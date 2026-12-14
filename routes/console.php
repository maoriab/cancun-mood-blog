<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Borra para siempre los artículos que llevan más de 30 días en la papelera.
// En el servidor necesita el cron de Laravel: * * * * * php artisan schedule:run
Schedule::command('model:prune')->daily();
