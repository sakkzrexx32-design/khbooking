<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Setting;
use App\Services\Emailer;
use App\Services\ObjectStorage;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    public function start(Request $request, string $reference)
    {
        $booking = Booking::where('reference', $reference)->firstOrFail();
        abort_unless(BookingController::canView($request, $booking), 403);
        if (! $booking->canPayDeposit()) {
            return redirect()->route('bookings.show', $reference);
        }

        try {
            $form = Payments::startDeposit(
                $booking,
                route('payway.callback'),
                route('deposit.return', $reference),
                route('bookings.show', $reference)
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('bookings.show', $reference)
                ->with('error', __('Payments are not available right now. Please try again later.'));
        }

        return view('bookings.pay', $form);
    }

    // Guest uploads a screenshot of the QR transfer; the owner checks it and marks the deposit paid.
    public function proof(Request $request, string $reference)
    {
        $booking = Booking::with('villa')->where('reference', $reference)->firstOrFail();
        abort_unless(BookingController::canView($request, $booking), 403);
        if (! $booking->canPayDeposit() || ! Setting::get('payment_qr_path')) {
            return redirect()->route('bookings.show', $reference);
        }

        $request->validate(['proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']], [
            'proof.*' => __('Please choose a JPG, PNG or WebP image of 5 MB or less.'),
        ]);

        try {
            $stored = ObjectStorage::putImage($request->file('proof'), 'proofs/'.$booking->id);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('The screenshot could not be uploaded. Please try again.'));
        }
        $booking->update(['deposit_proof_path' => $stored['path'], 'deposit_proof_type' => $stored['type'], 'deposit_proof_at' => now()]);

        try {
            Emailer::proofAlert($booking);
        } catch (\Throwable $e) {
            report($e);
        }
        try {
            \App\Services\Telegram::proofAlert($booking);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('bookings.show', $reference)->with('success', __('Screenshot received. We will check the payment and confirm your deposit.'));
    }

    public function back(Request $request, string $reference)
    {
        $tranId = (string) $request->query('tran');
        $booking = Booking::where('reference', $reference)->firstOrFail();
        abort_unless(DB::table('payment_transactions')->where('tran_id', $tranId)->where('booking_id', $booking->id)->exists(), 404);

        try {
            $state = Payments::refresh($tranId);
        } catch (\Throwable $e) {
            report($e);
            $state = 'pending';
        }

        if (! in_array($reference, $request->session()->get('booking_refs', []), true)) {
            $request->session()->push('booking_refs', $reference);
        }

        return redirect()->route('bookings.show', $reference)->with(
            $state === 'paid' ? 'success' : 'error',
            $state === 'paid' ? __('Payment received. Thank you!') : __('Payment is not completed yet.')
        );
    }

    // PayWay pushback. Its contents are not trusted: it only triggers a signed status check with PayWay.
    public function callback(Request $request)
    {
        $tranId = (string) $request->input('tran_id');
        if ($tranId !== '' && strlen($tranId) <= 20) {
            try {
                Payments::refresh($tranId);
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['ok' => false], 502);
            }
        }

        return response()->json(['ok' => true]);
    }
}
