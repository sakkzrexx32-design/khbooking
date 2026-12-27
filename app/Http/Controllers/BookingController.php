<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Villa;
use App\Services\Emailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function store(Request $request, Villa $villa)
    {
        abort_unless($villa->is_active, 404);
        if (auth()->guest()) {
            return redirect()->guest('/login');
        }

        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:6', 'max:40'],
            'email' => ['required', 'email', 'max:190'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$villa->max_guests],
            'event_type' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = DB::transaction(function () use ($villa, $data, $request) {
            Villa::whereKey($villa->id)->lockForUpdate()->first();
            if ($villa->bookings()->where('status', 'confirmed')->overlapping($data['check_in'], $data['check_out'])->exists()) {
                return null;
            }

            return $villa->bookings()->create($data + [
                'reference' => 'KH'.strtoupper(Str::random(10)),
                'total_price' => $villa->totalFor($data['check_in'], $data['check_out']),
                'locale' => app()->getLocale(),
                'user_id' => $request->user()?->id,
                'status' => 'pending',
            ]);
        });
        if (! $booking) {
            return back()->withInput()->withErrors(['check_in' => __('This villa is already booked for those dates. Please choose different dates.')]);
        }

        try {
            Emailer::bookingAlert($booking);
        } catch (\Throwable $e) {
            report($e);
        }
        try {
            \App\Services\Telegram::bookingAlert($booking);
        } catch (\Throwable $e) {
            report($e);
        }

        $request->session()->push('booking_refs', $booking->reference);

        $redirect = redirect()->route('bookings.show', $booking->reference);
        if (! $booking->canPayDeposit() || ! \App\Models\Setting::get('payment_qr_path')) {
            return $redirect;
        }
        try {
            $error = Emailer::paymentRequest($booking);
        } catch (\Throwable $e) {
            report($e);
            $error = $e->getMessage();
        }

        return $error
            ? $redirect->with('error', __('We could not email the payment details. Please pay using the QR code on this page.'))
            : $redirect->with('success', __('We emailed the payment QR code to :email.', ['email' => $booking->email]));
    }

    public function show(Request $request, string $reference)
    {
        $booking = Booking::with('villa')->where('reference', $reference)->first();
        if (! $booking || ! self::canView($request, $booking)) {
            return redirect()->route('bookings.lookup');
        }

        return view('bookings.show', ['booking' => $booking]);
    }

    // A booking is visible to the browser that made or looked it up, and to the account that owns it.
    public static function canView(Request $request, Booking $booking): bool
    {
        return in_array($booking->reference, $request->session()->get('booking_refs', []), true)
            || ($request->user() && $booking->user_id === $request->user()->id);
    }

    public function lookupForm()
    {
        return view('bookings.lookup');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:16'],
            'phone' => ['required', 'string', 'max:40'],
        ]);

        $booking = Booking::where('reference', strtoupper(trim($data['reference'])))->first();
        $digits = fn ($v) => preg_replace('/\D/', '', $v);
        if (! $booking || $digits($booking->phone) !== $digits($data['phone'])) {
            return back()->withInput()->withErrors(['reference' => __('No booking matches that reference and phone number.')]);
        }

        $request->session()->push('booking_refs', $booking->reference);

        return redirect()->route('bookings.show', $booking->reference);
    }
}
