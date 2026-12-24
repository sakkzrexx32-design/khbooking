@extends('layouts.app')

@section('content')
<section class="hero" data-testid="hero">
    <img src="https://static.prod-images.emergentagent.com/jobs/5bef6df2-be88-45fb-8542-00adb1dcdfd0/images/1db98585b94749a02d024208b40c122380fb93d6c97dec41d14c7e8f1942381b.jpeg" alt="{{ __('Party villas in Cambodia') }}">
    <div class="hero-text">
        <span class="eyebrow">{{ __('Cambodia · Private party villas') }}</span>
        <h1>{{ __('The whole villa.') }}<br>{{ __('Your whole crew.') }}</h1>
        <p>{{ __('Pick a villa, choose your dates, send a booking request. We confirm it and the place is yours for the night.') }}</p>
        <a href="{{ route('villas.index') }}" class="btn" data-testid="hero-browse-button">{{ __('Browse villas') }}</a>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <h2>{{ __('Villas to start with') }}</h2>
        <a href="{{ route('villas.index') }}" class="more" data-testid="see-all-villas-link">{{ __('See all villas') }} →</a>
    </div>
    <div class="grid" data-testid="featured-villas">
        @forelse ($villas as $villa)
            @include('partials.villa-card')
        @empty
            <p class="muted">{{ __('No villas listed yet.') }}</p>
        @endforelse
    </div>
</section>

<section class="section steps" data-testid="how-it-works">
    <div><span>01</span><h3>{{ __('Choose a villa') }}</h3><p>{{ __('Compare location, guest capacity and nightly price.') }}</p></div>
    <div><span>02</span><h3>{{ __('Send your dates') }}</h3><p>{{ __('Fill in the request form. No payment is taken online.') }}</p></div>
    <div><span>03</span><h3>{{ __('Get confirmed') }}</h3><p>{{ __('Track your request any time with your booking reference.') }}</p></div>
</section>
@endsection
