<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

// ABA PayWay hosted checkout with the owner's own merchant account.
class Payments
{
    public static function ready(): bool
    {
        return getenv('PAYWAY_MERCHANT_ID') && getenv('PAYWAY_API_KEY');
    }

    private static function base(): string
    {
        return Setting::get('payway_env') === 'production'
            ? 'https://checkout.payway.com.kh'
            : 'https://checkout-sandbox.payway.com.kh';
    }

    private static function hmac(string $message): string
    {
        return base64_encode(hash_hmac('sha512', $message, (string) getenv('PAYWAY_API_KEY'), true));
    }

    // Builds the signed form the browser posts to PayWay. The amount comes from the booking, never the request.
    public static function startDeposit(Booking $booking, string $callbackUrl, string $successUrl, string $cancelUrl): array
    {
        if (! self::ready()) {
            throw new RuntimeException('Payments are not configured yet');
        }

        $amount = number_format($booking->depositDue(), 2, '.', '');
        $tranId = 'D'.now('UTC')->format('ymdHis').Str::upper(Str::random(5));
        DB::table('payment_transactions')->insert([
            'tran_id' => $tranId, 'booking_id' => $booking->id, 'amount' => $amount, 'currency' => 'USD',
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $name = preg_split('/\s+/', trim($booking->guest_name), 2);
        $fields = [
            'req_time' => now('UTC')->format('YmdHis'),
            'merchant_id' => (string) getenv('PAYWAY_MERCHANT_ID'),
            'tran_id' => $tranId,
            'amount' => $amount,
            'items' => base64_encode(json_encode([['name' => 'Booking deposit '.$booking->reference, 'quantity' => 1, 'price' => $amount]])),
            'shipping' => '',
            'firstname' => Str::limit($name[0] ?? '', 20, ''),
            'lastname' => Str::limit($name[1] ?? '', 20, ''),
            'email' => (string) $booking->email,
            'phone' => Str::limit(preg_replace('/[^\d+]/', '', $booking->phone), 20, ''),
            'type' => 'purchase',
            'payment_option' => '',
            'return_url' => base64_encode($callbackUrl),
            'cancel_url' => $cancelUrl,
            'continue_success_url' => $successUrl.'?tran='.$tranId,
            'return_deeplink' => '',
            'currency' => 'USD',
            'custom_fields' => '',
            'return_params' => $booking->reference,
            'payout' => '',
            'lifetime' => '30',
            'additional_params' => '',
            'google_pay_token' => '',
            'skip_success_page' => '0',
            'credit_narration' => '',
            'debit_narration' => '',
        ];
        $fields['hash'] = self::hmac(implode('', $fields));

        return ['action' => self::base().'/api/payment-gateway/v1/payments/purchase', 'fields' => $fields];
    }

    // Asks PayWay for the real status of a transaction and records a payment exactly once.
    public static function refresh(string $tranId): string
    {
        $tx = DB::table('payment_transactions')->where('tran_id', $tranId)->first();
        if (! $tx) {
            return 'unknown';
        }
        if ($tx->status !== 'pending' || ! self::ready()) {
            return $tx->status;
        }

        $body = ['req_time' => now('UTC')->format('YmdHis'), 'merchant_id' => (string) getenv('PAYWAY_MERCHANT_ID'), 'tran_id' => $tranId];
        $body['hash'] = self::hmac($body['req_time'].$body['merchant_id'].$body['tran_id']);
        $resp = Http::acceptJson()->timeout(15)->post(self::base().'/api/payment-gateway/v1/payments/check-transaction-2', $body);
        if (! $resp->successful()) {
            throw new RuntimeException('PayWay status check failed with status '.$resp->status());
        }

        $data = $resp->json('data') ?? $resp->json() ?? [];
        $code = (int) ($data['payment_status_code'] ?? -1);
        $status = strtoupper((string) ($data['payment_status'] ?? ''));
        $paidAmount = (float) ($data['total_amount'] ?? $data['original_amount'] ?? $data['payment_amount'] ?? -1);
        $currency = strtoupper((string) ($data['original_currency'] ?? $data['payment_currency'] ?? 'USD'));

        if ($code === 0 && $status === 'APPROVED' && abs($paidAmount - (float) $tx->amount) < 0.005 && $currency === 'USD') {
            self::markPaid($tranId, $data);

            return 'paid';
        }
        if (in_array($status, ['DECLINED', 'REFUNDED', 'CANCELLED'], true)) {
            DB::table('payment_transactions')->where('id', $tx->id)->where('status', 'pending')
                ->update(['status' => strtolower($status), 'updated_at' => now()]);

            return strtolower($status);
        }

        return 'pending';
    }

    private static function markPaid(string $tranId, array $data): void
    {
        DB::transaction(function () use ($tranId, $data) {
            $tx = DB::table('payment_transactions')->where('tran_id', $tranId)->lockForUpdate()->first();
            if (! $tx || $tx->status !== 'pending') {
                return;
            }
            DB::table('payment_transactions')->where('id', $tx->id)->update([
                'status' => 'paid', 'apv' => Str::limit((string) ($data['apv'] ?? ''), 64, ''),
                'payment_type' => Str::limit((string) ($data['payment_type'] ?? ''), 64, ''),
                'paid_at' => now(), 'updated_at' => now(),
            ]);
            Booking::whereKey($tx->booking_id)->whereNull('deposit_paid_at')
                ->update(['deposit_amount' => $tx->amount, 'deposit_paid_at' => now()]);
        });
    }
}
