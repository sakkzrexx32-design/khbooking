<a href="{{ route('villas.show', $villa) }}" class="card" data-testid="villa-card-{{ $villa->slug }}">
    <div class="card-img">@if ($villa->cover())<img src="{{ $villa->cover() }}" alt="{{ $villa->displayName() }}" loading="lazy">@endif</div>
    <div class="card-body">
        <span class="eyebrow">{{ $villa->location }}</span>
        <h3>{{ $villa->displayName() }}</h3>
        <p class="meta">{{ __('Up to :guests guests · :bedrooms bedrooms', ['guests' => $villa->max_guests, 'bedrooms' => $villa->bedrooms]) }}</p>
        <p class="price"><strong>{{ \App\Models\Booking::money($villa->price_per_night) }}</strong> {{ __('/ night') }}</p>
    </div>
</a>
