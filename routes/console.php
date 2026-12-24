<?php

use App\Models\Booking;
use App\Services\Emailer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:remind-deposits {--url=}', function () {
    if ($url = $this->option('url')) {
        URL::forceRootUrl($url);
        URL::forceScheme('https');
    }
    $due = Booking::with('villa')->where('status', 'confirmed')->whereNull('deposit_paid_at')->whereNull('deposit_proof_path')
        ->whereNull('deposit_reminded_at')->whereNotNull('email')->where('confirmed_at', '<=', now()->subDay())
        ->where('check_in', '>=', now()->toDateString())->get();
    $sent = 0;
    foreach ($due as $booking) {
        if (! $booking->canPayDeposit()) {
            continue;
        }
        $booking->update(['deposit_reminded_at' => now()]);
        try {
            $error = Emailer::guestStatus($booking, true);
        } catch (\Throwable $e) {
            report($e);
            $error = $e->getMessage();
        }
        $error ? $this->warn("{$booking->reference}: {$error}") : $sent++;
    }
    $this->info("Deposit reminders sent: {$sent}");
})->purpose('Email guests who have not paid their deposit 24 hours after confirmation');
