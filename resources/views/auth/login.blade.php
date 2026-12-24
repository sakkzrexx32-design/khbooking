@extends('layouts.app')
@section('title', __('Log in'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">{{ __('Welcome back') }}</span>
    <h1 class="page-title">{{ __('Log in') }}</h1>
    <form method="POST" action="{{ route('login') }}" class="panel flat" data-testid="login-form">
        @csrf
        @error('email')<div class="errors" data-testid="login-error"><p>{{ $message }}</p></div>@enderror
        <label>{{ __('Email') }}<input type="email" name="email" value="{{ old('email') }}" required autofocus data-testid="login-email"></label>
        <label>{{ __('Password') }}<input type="password" name="password" required data-testid="login-password"></label>
        <button class="btn full" data-testid="login-submit">{{ __('Log in') }}</button>
        <p class="hint">{{ __('New here?') }} <a href="{{ route('register') }}" class="more" data-testid="login-register-link">{{ __('Create account') }}</a></p>
    </form>
</section>
@endsection
