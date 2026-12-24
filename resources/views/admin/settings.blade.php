@extends('layouts.app')
@section('title', __('Settings'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">{{ __('Admin') }}</span>
    <h1 class="page-title">{{ __('Settings') }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" class="panel flat" data-testid="settings-form">
        @csrf @method('PUT')
        @if ($errors->any())
            <div class="errors" data-testid="settings-error">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif

        <h2>{{ __('Deposit') }}</h2>
        <label>{{ __('Deposit, % of the booking total (0 turns deposits off)') }}
            <input type="number" name="deposit_percent" min="0" max="100" value="{{ old('deposit_percent', $depositPercent) }}" required data-testid="settings-deposit-percent">
        </label>
        <label>{{ __('Your payment QR photo (JPG, PNG or WebP, up to 5 MB)') }}
            <input type="file" name="payment_qr" accept="image/jpeg,image/png,image/webp" data-testid="settings-payment-qr">
        </label>
        @if ($qrSet)
            <div class="qr-preview" data-testid="settings-qr-preview">
                <img src="{{ route('payment.qr') }}?t={{ time() }}" alt="Payment QR">
                <label class="check"><input type="checkbox" name="remove_qr" value="1" data-testid="settings-remove-qr"> {{ __('Remove this QR photo') }}</label>
            </div>
        @endif
        <label>{{ __('Account name shown under the QR (so guests can check they are paying the right account)') }}
            <input type="text" name="payment_qr_name" maxlength="120" value="{{ old('payment_qr_name', $qrName) }}" data-testid="settings-payment-qr-name">
        </label>
        <p class="hint left" data-testid="settings-qr-state">
            {{ $qrSet ? __('Guests are emailed this QR right after they book. When the money arrives, press "Payment received, confirm" on the Bookings page.') : __('No QR photo yet, so guests are not shown a way to pay the deposit.') }}
        </p>
        <p class="hint left" data-testid="settings-payments-state">
            {{ $paymentsReady ? __('ABA PayWay is connected. Guests can also pay the deposit by card or KHQR on their booking page.') : __('Card payment (ABA PayWay) is not connected. Only the QR photo above is used.') }}
        </p>
        <label>{{ __('ABA PayWay mode') }}
            <span class="radios">
                <label class="check"><input type="radio" name="payway_env" value="sandbox" @checked(old('payway_env', $paywayEnv) === 'sandbox') data-testid="settings-payway-sandbox"> {{ __('Sandbox (test payments)') }}</label>
                <label class="check"><input type="radio" name="payway_env" value="production" @checked(old('payway_env', $paywayEnv) === 'production') data-testid="settings-payway-production"> {{ __('Live (real money)') }}</label>
            </span>
        </label>

        <h2>{{ __('Public holidays') }}</h2>
        <label>{{ __('Holiday dates, one per line as YYYY-MM-DD. Nights on these dates use each villa\'s holiday price.') }}
            <textarea name="holiday_dates" rows="6" placeholder="2027-04-14" data-testid="settings-holiday-dates">{{ old('holiday_dates', $holidayDates) }}</textarea>
        </label>

        <button class="btn full" data-testid="settings-save-button">{{ __('Save') }}</button>
    </form>
</section>
@endsection
