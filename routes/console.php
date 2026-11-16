<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Contact messages, bug reports and feature requests still waiting for DD Management (App\Jobs\DeliverToDdManagement).
Schedule::command('submissions:deliver')->everyTenMinutes()->withoutOverlapping();
