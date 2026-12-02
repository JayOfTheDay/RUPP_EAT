<?php

use App\Services\PaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:expire', function (PaymentService $payments) {
    $count = $payments->expireUnpaidOrders();
    $this->info("Cancelled $count unpaid KHQR/card order(s).");
})->purpose('Cancel KHQR / card orders that were not paid in time and return their stock');

// Run with `php artisan schedule:work` (dev) or a cron entry for `schedule:run` (production).
Schedule::command('payments:expire')->everyMinute()->withoutOverlapping();
