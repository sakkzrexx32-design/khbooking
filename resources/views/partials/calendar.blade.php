@php
    $today = now()->startOfDay();
    $weekStart = now()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
@endphp
<div class="cal" data-testid="availability-calendar">
    <div class="cal-head">
        <h3 class="sub">{{ __('Availability') }}</h3>
        <div class="cal-nav">
            <button type="button" class="mini" id="cal-prev" data-testid="calendar-prev" aria-label="Previous">‹</button>
            <button type="button" class="mini" id="cal-next" data-testid="calendar-next" aria-label="Next">›</button>
        </div>
    </div>
    <p class="muted cal-help">{{ __('Tap a free day for check-in, then another for check-out.') }}</p>
    <div class="cal-months">
        @for ($m = 0; $m < 8; $m++)
            @php $first = now()->startOfMonth()->addMonthsNoOverflow($m); @endphp
            <div class="cal-month" data-month="{{ $m }}">
                <h4>{{ $first->translatedFormat('F Y') }}</h4>
                <div class="cal-grid">
                    @for ($i = 0; $i < 7; $i++)<span class="dow">{{ $weekStart->copy()->addDays($i)->minDayName }}</span>@endfor
                    @for ($i = 1; $i < $first->dayOfWeekIso; $i++)<span></span>@endfor
                    @for ($d = 1; $d <= $first->daysInMonth; $d++)
                        @php $date = $first->copy()->day($d); $key = $date->toDateString(); @endphp
                        <button type="button" class="day {{ isset($nights[$key]) ? 'booked' : '' }}" data-date="{{ $key }}" @disabled($date->lt($today)) data-testid="calendar-day-{{ $key }}">{{ $d }}</button>
                    @endfor
                </div>
            </div>
        @endfor
    </div>
    <div class="cal-legend">
        <span><i class="sw free"></i>{{ __('Free') }}</span>
        <span><i class="sw booked"></i>{{ __('Booked') }}</span>
        <span><i class="sw picked"></i>{{ __('Your dates') }}</span>
    </div>
</div>
