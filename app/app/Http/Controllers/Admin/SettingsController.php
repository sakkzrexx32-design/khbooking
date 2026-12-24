<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Emailer;
use App\Services\ObjectStorage;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'alertEmail' => Setting::get('alert_email'),
            'depositPercent' => Setting::depositPercent(),
            'holidayDates' => implode("\n", Setting::holidays()),
            'paymentsReady' => \App\Services\Payments::ready(),
            'qrSet' => (bool) Setting::get('payment_qr_path'),
            'qrName' => Setting::get('payment_qr_name'),
            'paywayEnv' => Setting::get('payway_env') === 'production' ? 'production' : 'sandbox',
            'tgToken' => \App\Services\Telegram::hasToken(),
            'tgChat' => Setting::get('telegram_chat_id') ? (Setting::get('telegram_chat_name') ?: 'your chat') : null,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'alert_email' => ['nullable', 'email:rfc', 'max:190'],
            'deposit_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'holiday_dates' => ['nullable', 'string', 'max:5000'],
            'payway_env' => ['required', 'in:sandbox,production'],
            'payment_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'payment_qr_name' => ['nullable', 'string', 'max:120'],
        ]);

        $bad = [];
        foreach (preg_split('/[\s,]+/', trim($data['holiday_dates'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $parts = explode('-', $line);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $line) || ! checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                $bad[] = $line;
            }
        }
        if ($bad) {
            return back()->withInput()->withErrors(['holiday_dates' => 'These are not valid dates (use YYYY-MM-DD): '.implode(', ', array_slice($bad, 0, 5))]);
        }

        Setting::put('alert_email', $data['alert_email'] ?? null);
        Setting::put('deposit_percent', (string) $data['deposit_percent']);
        Setting::put('holiday_dates', $data['holiday_dates'] ?? '');
        Setting::put('payway_env', $data['payway_env']);
        Setting::put('payment_qr_name', $data['payment_qr_name'] ?? null);
        if ($request->boolean('remove_qr')) {
            Setting::put('payment_qr_path', null);
        }
        if ($request->hasFile('payment_qr')) {
            try {
                $stored = ObjectStorage::putImage($request->file('payment_qr'), 'payment-qr');
            } catch (\Throwable $e) {
                report($e);

                return back()->with('error', 'Settings saved, but the QR photo could not be uploaded. Please try again.');
            }
            Setting::put('payment_qr_path', $stored['path']);
            Setting::put('payment_qr_type', $stored['type']);
        }

        return back()->with('success', 'Settings saved.');
    }

    public function test()
    {
        $to = Setting::get('alert_email');
        if (! $to) {
            return back()->with('error', 'Save an alert email first.');
        }

        $html = '<table role="presentation" width="100%"><tr><td style="padding:24px;font-family:Arial,sans-serif">'
            .'<p style="font-size:15px;color:#111">This is a test. New booking requests will be emailed to this address.</p>'
            .'<p style="font-size:12px;color:#888">Sent by '.e(Emailer::FROM_NAME).'.</p></td></tr></table>';
        try {
            $error = Emailer::send([$to], Emailer::FROM_NAME.' test alert', $html);
        } catch (\Throwable $e) {
            report($e);
            $error = 'The email service could not be reached.';
        }

        return $error ? back()->with('error', $error) : back()->with('success', 'Test email sent to '.$to.'.');
    }
}
