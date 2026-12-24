@extends('layouts.app')
@section('title', __('Booking request').' '.$booking->reference)

@section('content')
<section class="section top narrow" data-testid="booking-details">
    <span class="eyebrow">{{ __('Booking request') }}</span>
    <h1 class="page-title" data-testid="booking-reference">{{ $booking->reference }}</h1>
    <p class="lead">
        {{ __('Status') }}: <span class="status {{ $booking->status }}" data-testid="booking-status">{{ __(ucfirst($booking->status)) }}</span>
        @if ($booking->deposit_paid_at)
            <span class="status confirmed" data-testid="booking-deposit-paid">{{ __('Deposit paid') }} · {{ \App\Models\Booking::money($booking->deposit_amount) }}</span>
        @endif
    </p>
    <p class="muted">{{ __('Save this reference. You need it with your phone number to check the booking later.') }}</p>

    @php $qr = \App\Models\Setting::get('payment_qr_path'); $card = \App\Services\Payments::ready(); @endphp
    @if ($booking->canPayDeposit() && ($qr || $card))
        <div class="panel flat deposit" data-testid="deposit-panel">
            <h2>{{ __('Deposit due') }}: <span data-testid="deposit-amount">{{ \App\Models\Booking::money($booking->depositDue()) }}</span></h2>
            <p class="muted">{{ $booking->status === 'confirmed' ? __('Your booking is confirmed. Pay the deposit to lock in your dates.') : __('Your booking is confirmed after we receive your payment.') }}</p>
            @if ($qr)
                <div class="qr-pay">
                    <img src="{{ route('payment.qr') }}" alt="{{ __('Payment QR code') }}" data-testid="deposit-qr-image">
                    <div class="qr-side">
                    <ol>
                        @if ($name = \App\Models\Setting::get('payment_qr_name'))<li>{{ __('Account name') }}: <strong data-testid="deposit-qr-name">{{ $name }}</strong></li>@endif
                        <li>{{ __('Scan the QR code with your banking app and pay :amount.', ['amount' => \App\Models\Booking::money($booking->depositDue())]) }}</li>
                        <li>{{ __('Write your booking reference :ref in the payment note.', ['ref' => $booking->reference]) }}</li>
                        <li>{{ __('Upload a screenshot of the payment below.') }}</li>
                    </ol>
                    <a href="{{ route('payment.qr') }}" download="khbooking-payment-qr.jpg" class="mini" data-testid="deposit-qr-download">{{ __('Save QR image') }}</a>
                    </div>
                </div>
                @if ($booking->deposit_proof_at)
                    <p class="estimate" data-testid="deposit-proof-received">{{ __('Screenshot received. We will check the payment and confirm your deposit.') }}</p>
                @endif
                <form method="POST" enctype="multipart/form-data" action="{{ route('deposit.proof', $booking->reference) }}" class="proof-form" data-testid="deposit-proof-form">
                    @csrf
                    @error('proof')<div class="errors" data-testid="deposit-proof-error"><p>{{ $message }}</p></div>@enderror
                    <label>{{ $booking->deposit_proof_at ? __('Send a different screenshot') : __('Payment screenshot') }}
                        <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required data-testid="deposit-proof-input">
                    </label>
                    <button class="btn" data-testid="deposit-proof-submit">{{ __('Send screenshot') }}</button>
                </form>
            @endif
            @if ($card)
                <form method="POST" action="{{ route('deposit.start', $booking->reference) }}" data-testid="deposit-form">
                    @csrf
                    <button class="btn {{ $qr ? 'ghost' : '' }}" data-testid="pay-deposit-button">{{ __('Pay by card') }}</button>
                </form>
            @endif
        </div>
    @endif

    <dl class="summary">
        <dt>{{ __('Villa') }}</dt><dd data-testid="booking-villa-name">{{ $booking->villa->displayName() }} · {{ $booking->villa->location }}</dd>
        <dt>{{ __('Dates') }}</dt><dd data-testid="booking-dates">{{ $booking->check_in->translatedFormat('d M Y') }} → {{ $booking->check_out->translatedFormat('d M Y') }} ({{ $booking->nights() }} {{ __($booking->nights() === 1 ? 'night' : 'nights') }})</dd>
        <dt>{{ __('Guests') }}</dt><dd>{{ $booking->guests }}</dd>
        <dt>{{ __('Name') }}</dt><dd>{{ $booking->guest_name }}</dd>
        <dt>{{ __('Phone') }}</dt><dd>{{ $booking->phone }}</dd>
        @if ($booking->event_type)<dt>{{ __('Occasion') }}</dt><dd>{{ $booking->event_type }}</dd>@endif
        @if ($booking->notes)<dt>{{ __('Notes') }}</dt><dd>{{ $booking->notes }}</dd>@endif
        <dt>{{ __('Total') }}</dt><dd><strong data-testid="booking-total">{{ \App\Models\Booking::money($booking->total_price) }}</strong></dd>
    </dl>
    <a href="{{ route('villas.index') }}" class="btn ghost" data-testid="back-to-villas-button">{{ __('Back to villas') }}</a>
</section>
@endsection
