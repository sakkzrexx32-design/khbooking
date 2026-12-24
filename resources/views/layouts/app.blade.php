<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('Party villas in Cambodia')) · KHBOOKING</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Kantumruy+Pro:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=6">
</head>
<body>
<header class="nav" data-testid="site-header">
    <a href="{{ route('home') }}" class="brand" data-testid="brand-link">KH<span>BOOKING</span></a>
    <nav>
        <a href="{{ route('villas.index') }}" data-testid="nav-villas">{{ __('Villas') }}</a>
        <a href="{{ route('bookings.lookup') }}" data-testid="nav-my-booking">{{ __('My booking') }}</a>
        @auth
            @if (auth()->user()->is_admin)
                <a href="{{ route('admin.dashboard') }}" data-testid="nav-admin-bookings">{{ __('Bookings') }}</a>
                <a href="{{ route('admin.villas.index') }}" data-testid="nav-admin-villas">{{ __('Manage villas') }}</a>
                <a href="{{ route('admin.admins.index') }}" data-testid="nav-admin-admins">{{ __('Admins') }}</a>
                <a href="{{ route('admin.settings') }}" data-testid="nav-admin-settings">{{ __('Settings') }}</a>
            @else
                <a href="{{ route('account') }}" data-testid="nav-account">{{ __('My account') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="link" data-testid="logout-button">{{ __('Log out') }}</button>
            </form>
        @else
            <a href="{{ route('login') }}" data-testid="nav-login">{{ __('Log in') }}</a>
            <a href="{{ route('register') }}" class="nav-cta" data-testid="nav-register">{{ __('Sign up') }}</a>
        @endauth
        <span class="lang" data-testid="lang-switch">
            <a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'on' : '' }}" data-testid="lang-en">EN</a>
            <a href="{{ route('locale', 'km') }}" class="{{ app()->getLocale() === 'km' ? 'on' : '' }}" data-testid="lang-km">ខ្មែរ</a>
        </span>
    </nav>
</header>

@if (session('success'))
    <div class="flash ok" data-testid="flash-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="flash bad" data-testid="flash-error">{{ session('error') }}</div>
@endif

<main>@yield('content')</main>

<footer class="footer" data-testid="site-footer">
    <div>
        <div class="brand">KH<span>BOOKING</span></div>
        <p>{{ __('Party villa booking across Cambodia.') }}</p>
    </div>
    <div class="footer-links">
        <a href="{{ route('villas.index') }}">{{ __('Villas') }}</a>
        <a href="{{ route('bookings.lookup') }}">{{ __('My booking') }}</a>
        <a href="{{ route('login') }}" data-testid="footer-login-link">{{ __('Log in') }}</a>
    </div>
</footer>
</body>
</html>
