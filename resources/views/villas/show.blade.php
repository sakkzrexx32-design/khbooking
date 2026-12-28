@extends('layouts.app')
@section('title', $villa->displayName())

@section('content')
@php $gallery = $villa->gallery(); @endphp
<section class="section top detail">
    <div class="detail-main">
        <span class="eyebrow">{{ $villa->location }}</span>
        <h1 class="page-title" data-testid="villa-name">{{ $villa->displayName() }}</h1>
        <div class="detail-img">@if ($gallery)<img src="{{ $gallery[0] }}" alt="{{ $villa->name }}" id="gallery-main" data-testid="gallery-main-image">@endif</div>
        @if (count($gallery) > 1)
            <div class="thumbs" data-testid="gallery-thumbs">
                @foreach ($gallery as $i => $url)
                    <button type="button" class="thumb {{ $i === 0 ? 'on' : '' }}" data-src="{{ $url }}" data-testid="gallery-thumb-{{ $i }}"><img src="{{ $url }}" alt="{{ $villa->name }} {{ $i + 1 }}" loading="lazy"></button>
                @endforeach
            </div>
        @endif
        <div class="facts">
            <div><strong data-testid="villa-price">{{ \App\Models\Booking::money($villa->price_per_night) }}</strong><span>{{ __('per night') }}</span></div>
            <div><strong data-testid="villa-max-guests">{{ $villa->max_guests }}</strong><span>{{ __('guests max') }}</span></div>
            <div><strong>{{ $villa->bedrooms }}</strong><span>{{ __('bedrooms') }}</span></div>
        </div>
        @if ($villa->weekend_price || $villa->holiday_price)
            <p class="rates" data-testid="villa-special-rates">
                @if ($villa->weekend_price)<span>{{ __('Fri & Sat nights') }}: <strong data-testid="villa-weekend-price">{{ \App\Models\Booking::money($villa->weekend_price) }}</strong></span>@endif
                @if ($villa->holiday_price)<span>{{ __('Public holidays') }}: <strong data-testid="villa-holiday-price">{{ \App\Models\Booking::money($villa->holiday_price) }}</strong></span>@endif
            </p>
        @endif
        <p class="lead" data-testid="villa-description">{{ $villa->displayDescription() }}</p>
        @if ($villa->amenityList())
            <ul class="chips" data-testid="villa-amenities">
                @foreach ($villa->amenityList() as $amenity)<li>{{ $amenity }}</li>@endforeach
            </ul>
        @endif
        @include('partials.calendar')
    </div>

    @guest
    <div class="panel">
        <h2>{{ __('Request this villa') }}</h2>
        <p class="hint">{{ __('Please log in to book this villa.') }}</p>
        <a href="{{ url('/login') }}" class="btn full">{{ __('Log in to book') }}</a>
    </div>
    @endguest

    <form method="POST" action="{{ route('bookings.store', $villa) }}" class="panel" @guest style="display:none" @endguest data-testid="booking-form">
        @csrf
        <h2>{{ __('Request this villa') }}</h2>
        @if ($errors->any())
            <div class="errors" data-testid="booking-form-errors">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div class="row">
            <label>{{ __('Check-in') }}<input type="date" name="check_in" id="check_in" min="{{ now()->toDateString() }}" value="{{ old('check_in') }}" required data-testid="booking-check-in"></label>
            <label>{{ __('Check-out') }}<input type="date" name="check_out" id="check_out" min="{{ now()->addDay()->toDateString() }}" value="{{ old('check_out') }}" required data-testid="booking-check-out"></label>
        </div>
        <label>{{ __('Guests (max :max)', ['max' => $villa->max_guests]) }}<input type="number" name="guests" min="1" max="{{ $villa->max_guests }}" value="{{ old('guests') }}" required data-testid="booking-guests"></label>
        <label>{{ __('Your name') }}<input type="text" name="guest_name" maxlength="120" value="{{ old('guest_name', auth()->user()?->name) }}" required data-testid="booking-name"></label>
        <label>{{ __('Phone / Telegram number') }}<input type="tel" name="phone" maxlength="40" value="{{ old('phone', auth()->user()?->phone) }}" required data-testid="booking-phone"></label>
        <label>{{ __('Email') }}<input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required data-testid="booking-email"></label>
        <label>{{ __('Occasion (optional)') }}<input type="text" name="event_type" maxlength="80" placeholder="{{ __('Birthday, company party…') }}" value="{{ old('event_type') }}" data-testid="booking-event-type"></label>
        <label>{{ __('Notes (optional)') }}<textarea name="notes" rows="3" maxlength="2000" data-testid="booking-notes">{{ old('notes') }}</textarea></label>
        <p class="estimate" id="estimate" data-testid="booking-estimate" data-price="{{ $villa->price_per_night }}" data-weekend="{{ $villa->weekend_price }}" data-holiday="{{ $villa->holiday_price }}" data-holidays="{{ implode(',', \App\Models\Setting::holidays()) }}"
           data-empty="{{ __('Select dates to see the total.') }}" data-night="{{ __('night') }}" data-nights="{{ __('nights') }}" data-total="{{ __('total') }}"
           data-taken="{{ __('Those dates include a booked night. Please pick other dates.') }}"></p>
        <button class="btn full" data-testid="booking-submit-button">{{ __('Send booking request') }}</button>
        <p class="hint">{{ __('We email you the payment QR code. Your booking is confirmed after we receive your payment.') }}</p>
    </form>
</section>

<script>
(function () {
    var a = document.getElementById('check_in'), b = document.getElementById('check_out'), out = document.getElementById('estimate');
    var days = Array.prototype.slice.call(document.querySelectorAll('.cal .day'));
    var months = Array.prototype.slice.call(document.querySelectorAll('.cal-month'));
    var booked = {}, offset = 0;
    days.forEach(function (d) { if (d.classList.contains('booked')) booked[d.dataset.date] = true; });

    function next(date) { var d = new Date(date + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + 1); return d.toISOString().slice(0, 10); }
    var base = parseFloat(out.dataset.price), wk = parseFloat(out.dataset.weekend), hol = parseFloat(out.dataset.holiday);
    var holidays = out.dataset.holidays ? out.dataset.holidays.split(',') : [];
    function nightPrice(date) {
        var dow = new Date(date + 'T00:00:00Z').getUTCDay();
        if (hol && holidays.indexOf(date) !== -1) return hol;
        if (wk && (dow === 5 || dow === 6)) return wk;
        return base;
    }
    function stayTotal(from, to) { var t = 0; for (var d = from; d < to; d = next(d)) t += nightPrice(d); return Math.round(t * 100) / 100; }
    function rangeTaken(from, to) { for (var d = from; d < to; d = next(d)) { if (booked[d]) return true; } return false; }

    function render() {
        if (a.value && b.min !== next(a.value)) b.min = next(a.value);
        var nights = Math.round((new Date(b.value) - new Date(a.value)) / 86400000);
        var taken = nights > 0 && rangeTaken(a.value, b.value);
        out.textContent = taken ? out.dataset.taken : nights > 0
            ? nights + ' ' + (nights === 1 ? out.dataset.night : out.dataset.nights) + ' · ' + out.dataset.total + ' $' + stayTotal(a.value, b.value).toLocaleString('en-US')
            : out.dataset.empty;
        days.forEach(function (d) {
            var k = d.dataset.date;
            d.classList.toggle('picked', k === a.value || (nights > 0 && k === b.value));
            d.classList.toggle('between', nights > 0 && k > a.value && k < b.value);
        });
        months.forEach(function (m, i) { m.hidden = i < offset || i > offset + 1; });
    }

    days.forEach(function (d) {
        d.addEventListener('click', function () {
            var k = d.dataset.date;
            if (a.value && !b.value && k > a.value && !rangeTaken(a.value, k)) { b.value = k; }
            else if (!booked[k]) { a.value = k; b.value = ''; }
            render();
        });
    });
    document.getElementById('cal-prev').addEventListener('click', function () { offset = Math.max(0, offset - 1); render(); });
    document.getElementById('cal-next').addEventListener('click', function () { offset = Math.min(months.length - 2, offset + 1); render(); });
    a.addEventListener('change', render); b.addEventListener('change', render);

    var main = document.getElementById('gallery-main');
    Array.prototype.forEach.call(document.querySelectorAll('.thumb'), function (t) {
        t.addEventListener('click', function () {
            main.src = t.dataset.src;
            Array.prototype.forEach.call(document.querySelectorAll('.thumb'), function (o) { o.classList.toggle('on', o === t); });
        });
    });
    render();
})();
</script>
@endsection
