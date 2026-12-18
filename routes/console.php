<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Production Automated Scheduled Tasks
|--------------------------------------------------------------------------
*/

// 1. Daily Automated Database Backup Snapshot
Schedule::call(function () {
    \App\Services\BackupService::createDatabaseBackup('Automated daily scheduled backup');
})->dailyAt('02:00')->name('pharmacy-daily-backup');

// 2. Daily Backup Retention Cleaner (Purge backups older than retention policy)
Schedule::call(function () {
    \App\Services\BackupService::cleanOldBackups();
})->dailyAt('02:30')->name('pharmacy-backup-retention');

// 3. Daily Expiry & Near-Expiry Batch Scanner
Schedule::call(function () {
    app(\App\Services\ExpiryManagementService::class)->getExpiryOverview();
})->dailyAt('01:00')->name('pharmacy-expiry-scan');

// 4. Hourly Low-Stock & Reorder Audit
Schedule::call(function () {
    app(\App\Services\InventoryService::class)->getLowStockMedicines();
})->hourly()->name('pharmacy-low-stock-check');

