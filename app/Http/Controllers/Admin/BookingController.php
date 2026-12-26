<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Villa;
use App\Services\Emailer;
use App\Services\ObjectStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), Booking::STATUSES, true) ? $request->query('status') : null;

        return view('admin.dashboard', [
            'status' => $status,
            'bookings' => Booking::with('villa')->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString(),
            'counts' => Booking::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'confirmedValue' => Booking::where('status', 'confirmed')->where('check_out', '>=', now()->toDateString())->sum('total_price'),
            'depositsPaid' => Booking::whereNotNull('deposit_paid_at')->sum('deposit_amount'),
            'months' => $this->months(),
            'topVillas' => Villa::select('villas.id', 'villas.name')
                ->join('bookings', 'bookings.villa_id', '=', 'villas.id')->where('bookings.status', 'confirmed')
                ->selectRaw('count(*) as bookings_count, sum(' . (Booking::query()->getConnection()->getDriverName() === 'pgsql' ? 'check_out::date - check_in::date' : 'datediff(check_out, check_in)') . ') as nights, sum(total_price) as income')
                ->groupBy('villas.id', 'villas.name')->orderByDesc('nights')->limit(5)->get(),
        ]);
    }

    private function months(): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $income = Booking::where('status', 'confirmed')->where('check_in', '>=', $start->toDateString())
            ->selectRaw("" . (Booking::query()->getConnection()->getDriverName() === 'pgsql' ? "to_char(check_in, 'YYYY-MM')" : "date_format(check_in, '%Y-%m')") . " as m, sum(total_price) as v")->groupBy('m')->pluck('v', 'm');
        $deposits = Booking::where('deposit_paid_at', '>=', $start)
            ->selectRaw("" . (Booking::query()->getConnection()->getDriverName() === 'pgsql' ? "to_char(deposit_paid_at, 'YYYY-MM')" : "date_format(deposit_paid_at, '%Y-%m')") . " as m, sum(deposit_amount) as v")->groupBy('m')->pluck('v', 'm');

        return collect(range(0, 5))->map(function ($i) use ($start, $income, $deposits) {
            $m = $start->copy()->addMonths($i);
            $key = $m->format('Y-m');

            return ['key' => $key, 'label' => $m->translatedFormat('M Y'), 'income' => (float) ($income[$key] ?? 0), 'deposits' => (float) ($deposits[$key] ?? 0)];
        })->all();
    }

    public function proof(Booking $booking)
    {
        abort_unless($booking->deposit_proof_path, 404);
        try {
            $file = ObjectStorage::cachedFile($booking->deposit_proof_path);
        } catch (\Throwable $e) {
            report($e);
            abort(502, 'Image is temporarily unavailable.');
        }

        return response()->file($file, ['Content-Type' => $booking->deposit_proof_type ?: 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    // "Payment received, confirm": records the money, confirms the booking and emails the guest.
    public function markDeposit(Booking $booking)
    {
        $result = DB::transaction(function () use ($booking) {
            Villa::whereKey($booking->villa_id)->lockForUpdate()->first();
            $booking->refresh();
            if (! $booking->canPayDeposit()) {
                return "Booking {$booking->reference} has no payment waiting.";
            }
            $clash = Booking::where('villa_id', $booking->villa_id)->where('id', '!=', $booking->id)
                ->where('status', 'confirmed')->overlapping($booking->check_in, $booking->check_out)->first();
            if ($clash) {
                return "Cannot confirm {$booking->reference}: dates overlap confirmed booking {$clash->reference}. Return the guest's money if they paid.";
            }
            $data = ['deposit_amount' => $booking->depositDue(), 'deposit_paid_at' => now()];
            if ($booking->status !== 'confirmed') {
                $data += ['status' => 'confirmed', 'confirmed_at' => now()];
            }
            $booking->update($data);

            return null;
        });
        if ($result) {
            return back()->with('error', $result);
        }

        $message = "Payment received. Booking {$booking->reference} is confirmed.";

        return back()->with('success', $message.$this->emailGuest($booking));
    }

    private function emailGuest(Booking $booking): string
    {
        if (! $booking->email) {
            return ' The guest left no email, so no email was sent.';
        }
        try {
            $error = Emailer::guestStatus($booking);
        } catch (\Throwable $e) {
            report($e);
            $error = 'The email service could not be reached.';
        }

        return $error ? " The guest email was not sent: {$error}" : " The guest was emailed at {$booking->email}.";
    }

    public function undoDeposit(Booking $booking)
    {
        $booking->update(['deposit_amount' => null, 'deposit_paid_at' => null]);

        return back()->with('success', "Deposit for {$booking->reference} is back to unpaid.");
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Booking::STATUSES)]]);

        $clash = DB::transaction(function () use ($booking, $data) {
            Villa::whereKey($booking->villa_id)->lockForUpdate()->first();
            if ($data['status'] === 'confirmed') {
                $clash = Booking::where('villa_id', $booking->villa_id)->where('id', '!=', $booking->id)
                    ->where('status', 'confirmed')->overlapping($booking->check_in, $booking->check_out)->first();
                if ($clash) {
                    return $clash;
                }
            }
            if ($data['status'] === 'confirmed' && $booking->status !== 'confirmed') {
                $data += ['confirmed_at' => now(), 'deposit_reminded_at' => null];
            }
            $booking->update($data);

            return null;
        });
        if ($clash) {
            return back()->with('error', "Cannot confirm {$booking->reference}: dates overlap confirmed booking {$clash->reference}.");
        }

        $message = "Booking {$booking->reference} marked {$data['status']}.";
        if (in_array($data['status'], ['confirmed', 'cancelled'], true)) {
            $message .= $this->emailGuest($booking);
        }
        if ($data['status'] === 'cancelled' && $booking->deposit_paid_at) {
            $message .= ' A deposit was already paid for this booking; return it to the guest yourself if needed.';
        }

        return back()->with('success', $message);
    }
}
