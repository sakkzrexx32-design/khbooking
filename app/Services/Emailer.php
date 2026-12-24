<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Emailer
{
    public const FROM_NAME = 'KHBOOKING';

    // Returns null on success, or a short reason the email was not sent.
    // $qrFile is attached inside the email wherever the HTML says cid:payment-qr.
    public static function send(array $to, string $subject, string $html, ?string $idempotencyKey = null, ?string $qrFile = null): ?string
    {
        EmailGuard::assertSafe($subject, $html);

        if (self::usesGmail()) {
            return self::sendSmtp($to, $subject, $html, $qrFile);
        }
        // The hosted email service cannot attach files, so it loads the QR from the website.
        $html = str_replace('cid:payment-qr', e(route('payment.qr')), $html);
        EmailGuard::assertSafe($subject, $html);

        $key = getenv('EMERGENT_EMAIL_KEY');
        if (! $key) {
            return 'Email is not configured yet.';
        }
        $base = rtrim(trim((string) getenv('INTEGRATION_PROXY_URL')) ?: 'https://integrations.emergentagent.com', '/');
        $payload = ['to' => $to, 'subject' => $subject, 'html' => $html, 'from_name' => self::FROM_NAME];
        if ($idempotencyKey) {
            $payload['idempotency_key'] = $idempotencyKey;
        }

        $resp = Http::timeout(15)->withHeaders(['X-Email-Key' => $key])->post($base.'/api/v1/email/send', $payload);
        if ($resp->status() === 202) {
            return null;
        }

        $code = $resp->json('code');
        Log::warning('Email send failed', ['status' => $resp->status(), 'code' => $code, 'body' => substr($resp->body(), 0, 200)]);

        return match (true) {
            in_array($code, ['insufficient_credits', 'integration_disabled', 'daily_limit_reached'], true) => 'Email is paused on the account ('.$code.').',
            $resp->status() === 422 => 'That address could not receive the email.',
            $resp->status() === 429 => 'Too many emails right now, try again in a few minutes.',
            default => 'The email service did not accept the message.',
        };
    }

    private static function usesGmail(): bool
    {
        return config('mail.default') === 'smtp' && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password');
    }

    private static function sendSmtp(array $to, string $subject, string $html, ?string $qrFile): ?string
    {
        try {
            Mail::html($html, function ($message) use ($to, $subject, $qrFile) {
                // Gmail only sends as the signed-in account.
                $message->to($to)->subject($subject)->from(config('mail.mailers.smtp.username'), self::FROM_NAME);
                if ($qrFile) {
                    $type = Setting::get('payment_qr_type') ?: 'image/jpeg';
                    $message->getSymfonyMessage()->embedFromPath($qrFile, 'payment-qr', $type);
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return 'Gmail did not accept the message. Check MAIL_USERNAME and MAIL_PASSWORD in .env.';
        }

        return null;
    }

    public static function adminAddress(): ?string
    {
        return Setting::get('alert_email') ?: config('services.admin_email');
    }

    // Email links must be public https, so a site running on your own computer gets no link.
    private static function link(string $path, string $label, string $style): string
    {
        $url = url($path);

        return str_starts_with($url, 'https://')
            ? '<p style="margin:24px 0 0"><a href="'.e($url).'" style="'.$style.'">'.e($label).'</a></p>'
            : '';
    }

    public static function bookingAlert(Booking $booking): void
    {
        $to = self::adminAddress();
        if (! $to) {
            return;
        }

        $rows = [
            'Reference' => $booking->reference,
            'Villa' => $booking->villa->name.' · '.$booking->villa->location,
            'Dates' => $booking->check_in->format('d M Y').' to '.$booking->check_out->format('d M Y').' ('.$booking->nights().' nights)',
            'Guests' => $booking->guests,
            'Total' => Booking::money($booking->total_price),
            'Name' => $booking->guest_name,
            'Phone' => $booking->phone,
            'Email' => $booking->email ?: '-',
            'Occasion' => $booking->event_type ?: '-',
            'Notes' => $booking->notes ?: '-',
        ];
        $lines = '';
        foreach ($rows as $label => $value) {
            $lines .= '<tr><td style="padding:6px 16px 6px 0;color:#777;font-size:14px;vertical-align:top">'.e($label)
                .'</td><td style="padding:6px 0;font-size:14px;color:#111">'.nl2br(e((string) $value)).'</td></tr>';
        }
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:24px;font-family:Arial,sans-serif">'
            .'<h2 style="margin:0 0 16px;font-size:20px;color:#111">New booking request</h2>'
            .'<table role="presentation" cellpadding="0" cellspacing="0">'.$lines.'</table>'
            .self::link('/admin', 'Open the bookings list', 'color:#d9531e;font-size:14px')
            .'<p style="margin:24px 0 0;font-size:12px;color:#888">Sent by '.e(self::FROM_NAME).' when a guest submits a booking request.</p>'
            .'</td></tr></table>';

        self::send([$to], 'New booking request '.$booking->reference.' – '.$booking->villa->name, $html, 'booking-alert-'.$booking->reference);
    }

    public static function proofAlert(Booking $booking): void
    {
        $to = self::adminAddress();
        if (! $to) {
            return;
        }
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:24px;font-family:Arial,sans-serif">'
            .'<h2 style="margin:0 0 16px;font-size:20px;color:#111">Deposit screenshot uploaded</h2>'
            .'<p style="margin:0;font-size:15px;color:#111">'.e($booking->guest_name).' uploaded a payment screenshot for booking <strong>'.e($booking->reference)
            .'</strong> ('.e($booking->villa->name).'). Deposit due: '.e(Booking::money($booking->depositDue())).'.</p>'
            .'<p style="margin:16px 0 0;font-size:15px;color:#111">Check the money arrived in your bank app, then press "Payment received, confirm".</p>'
            .self::link('/admin', 'Open the bookings list', 'color:#d9531e;font-size:14px')
            .'<p style="margin:24px 0 0;font-size:12px;color:#888">Sent by '.e(self::FROM_NAME).'.</p></td></tr></table>';

        self::send([$to], 'Deposit screenshot for '.$booking->reference, $html, 'proof-'.$booking->reference.'-'.$booking->deposit_proof_at->timestamp);
    }

    // Tells the guest, in the language they booked in, that the booking was confirmed or cancelled.
    public static function guestStatus(Booking $booking, bool $reminder = false): ?string
    {
        $loc = $booking->locale === 'km' ? 'km' : 'en';
        $t = fn (string $key, array $replace = []) => __($key, $replace, $loc);
        $confirmed = $booking->status === 'confirmed';
        $villa = $booking->villa->displayName($loc);

        $subject = $t($reminder ? 'Reminder: please pay your deposit' : ($confirmed ? 'Your booking is confirmed' : 'Your booking was cancelled')).' – '.$booking->reference;
        $intro = $t($reminder
            ? 'Your booking :ref for :villa is confirmed, but we have not received your deposit yet.'
            : ($confirmed
            ? 'Your booking request :ref for :villa has been confirmed.'
            : 'Your booking request :ref for :villa has been cancelled.'), ['ref' => $booking->reference, 'villa' => $villa]);

        $rows = [
            $t('Villa') => $villa.' · '.$booking->villa->location,
            $t('Dates') => $booking->check_in->locale($loc)->translatedFormat('d M Y').' → '.$booking->check_out->locale($loc)->translatedFormat('d M Y'),
            $t('Guests') => $booking->guests,
            $t('Total') => Booking::money($booking->total_price),
        ];
        $lines = '';
        foreach ($rows as $label => $value) {
            $lines .= '<tr><td style="padding:6px 16px 6px 0;color:#777;font-size:14px;vertical-align:top">'.e($label)
                .'</td><td style="padding:6px 0;font-size:14px;color:#111">'.e((string) $value).'</td></tr>';
        }

        // Only reached when a booking is confirmed by hand without payment, or by the reminder command.
        if ($confirmed && $booking->canPayDeposit() && Setting::get('payment_qr_path')) {
            return self::paymentRequest($booking, $reminder);
        }
        if ($confirmed && $booking->deposit_paid_at) {
            $lines .= '<tr><td style="padding:6px 16px 6px 0;color:#777;font-size:14px">'.e($t('Deposit paid'))
                .'</td><td style="padding:6px 0;font-size:14px;color:#111">'.e(Booking::money($booking->deposit_amount)).'</td></tr>';
        }

        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:24px;font-family:Arial,sans-serif">'
            .'<p style="margin:0 0 8px;font-size:15px;color:#111">'.e($t('Hello :name,', ['name' => $booking->guest_name])).'</p>'
            .'<p style="margin:0 0 16px;font-size:15px;color:#111">'.e($intro).'</p>'
            .'<table role="presentation" cellpadding="0" cellspacing="0">'.$lines.'</table>'
            .'<p style="margin:24px 0 0;font-size:12px;color:#888">'.e($t('Sent by :app. We never ask for your password or card details by email.', ['app' => self::FROM_NAME])).'</p>'
            .'</td></tr></table>';

        return self::send([$booking->email], $subject, $html, ($reminder ? 'reminder-' : 'guest-').$booking->reference.'-'.$booking->status.'-'.$booking->updated_at->timestamp);
    }

    // Asks the guest to pay with the admin's QR code, in the language they booked in.
    public static function paymentRequest(Booking $booking, bool $reminder = false): ?string
    {
        $path = Setting::get('payment_qr_path');
        if (! $path) {
            return 'No payment QR is saved in Settings.';
        }
        $loc = $booking->locale === 'km' ? 'km' : 'en';
        $t = fn (string $key, array $replace = []) => __($key, $replace, $loc);
        $amount = Booking::money($booking->depositDue());
        $public = str_starts_with(url('/'), 'https://');
        $p = fn (string $text) => '<p style="margin:0 0 12px;font-size:15px;color:#111">'.e($text).'</p>';
        $name = Setting::get('payment_qr_name');

        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:24px;font-family:Arial,sans-serif">'
            .$p($t('Hello :name,', ['name' => $booking->guest_name]))
            .$p($t('We received your booking request :ref for :villa.', ['ref' => $booking->reference, 'villa' => $booking->villa->displayName($loc)]))
            .$p($t('Dates').': '.$booking->check_in->format('d/m/Y').' → '.$booking->check_out->format('d/m/Y'))
            .$p($t('Total').': '.Booking::money($booking->total_price))
            .$p($t('To lock in your dates, please pay the deposit of :amount.', ['amount' => $amount]))
            .'<img src="cid:payment-qr" alt="'.e($t('Payment QR code')).'" width="240" style="display:block;width:240px;max-width:100%;margin:0 0 12px">'
            .($name ? $p($t('Account name').': '.$name) : '')
            .$p($t('Write your booking reference :ref in the payment note.', ['ref' => $booking->reference]))
            .$p($public
                ? $t('After paying, upload a screenshot of the transfer on My booking so we can confirm your deposit.')
                : $t('After paying, reply to this email with a screenshot of the transfer.'))
            .$p($t('Your booking is confirmed after we receive your payment.'))
            .self::link('/my-booking', $t('My booking'), 'color:#d9531e;font-size:14px')
            .'</td></tr></table>';

        $subject = $t($reminder ? 'Reminder: please pay your deposit' : 'Please pay to confirm your booking').' – '.$booking->reference;

        return self::send([$booking->email], $subject, $html, ($reminder ? 'reminder-' : 'pay-').$booking->reference, ObjectStorage::cachedFile($path));
    }
}
