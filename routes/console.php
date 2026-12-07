<?php

use App\Services\InactiveAccountService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('accounts:deactivate-inactive {--days= : Override inactivity threshold in days}', function (InactiveAccountService $service) {
    $daysOpt = $this->option('days');
    $days = ($daysOpt !== null && $daysOpt !== '') ? (int) $daysOpt : null;

    $result = $service->deactivateInactiveAccounts($days, true);
    $this->info("Checked inactive Resident/BHW accounts (threshold: {$result['days']} days). Deactivated: {$result['count']}.");
    foreach ($result['users'] as $name) {
        $this->line(" - {$name}");
    }
})->purpose('Automatically deactivate Resident and BHW accounts inactive for 1 month (or configured days)');

Schedule::command('accounts:deactivate-inactive')->daily();
