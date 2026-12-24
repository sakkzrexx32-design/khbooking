@extends('layouts.app')
@section('title', __('Sign up'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">{{ __('Keep all your bookings in one place') }}</span>
    <h1 class="page-title">{{ __('Sign up') }}</h1>
    <form method="POST" action="{{ route('register') }}" class="panel flat" data-testid="register-form">
        @csrf
        @if ($errors->any())
            <div class="errors" data-testid="register-errors">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <label>{{ __('Your name') }}<input type="text" name="name" maxlength="120" value="{{ old('name') }}" required data-testid="register-name"></label>
        <label>{{ __('Email') }}<input type="email" name="email" value="{{ old('email') }}" required data-testid="register-email"></label>
        <label>{{ __('Phone / Telegram number') }}<input type="tel" name="phone" maxlength="40" value="{{ old('phone') }}" data-testid="register-phone"></label>
        <label>{{ __('Password (at least 8 characters)') }}<input type="password" name="password" minlength="8" required data-testid="register-password"></label>
        <label>{{ __('Confirm password') }}<input type="password" name="password_confirmation" minlength="8" required data-testid="register-password-confirm"></label>
        <button class="btn full" data-testid="register-submit">{{ __('Create account') }}</button>
        <p class="hint">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="more" data-testid="register-login-link">{{ __('Log in') }}</a></p>
    </form>
</section>
@endsection
