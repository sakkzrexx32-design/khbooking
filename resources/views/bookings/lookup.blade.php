@extends('layouts.app')
@section('title', __('My booking'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">{{ __('Check a request') }}</span>
    <h1 class="page-title">{{ __('Find my booking') }}</h1>
    <form method="POST" action="{{ route('bookings.lookup') }}" class="panel flat" data-testid="lookup-form">
        @csrf
        @error('reference')<div class="errors" data-testid="lookup-error"><p>{{ $message }}</p></div>@enderror
        <label>{{ __('Booking reference') }}<input type="text" name="reference" maxlength="16" value="{{ old('reference') }}" required data-testid="lookup-reference"></label>
        <label>{{ __('Phone number used for the booking') }}<input type="tel" name="phone" maxlength="40" value="{{ old('phone') }}" required data-testid="lookup-phone"></label>
        <button class="btn full" data-testid="lookup-submit-button">{{ __('Show booking') }}</button>
    </form>
</section>
@endsection
