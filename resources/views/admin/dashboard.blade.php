@extends('layouts.app')
@section('title', __('Bookings'))

@section('content')
<section class="section top" data-testid="admin-dashboard">
    <span class="eyebrow">{{ __('Admin') }}</span>
    <h1 class="page-title">{{ __('Bookings') }}</h1>

    <div class="facts stats">
        <div><strong data-testid="stat-pending">{{ $counts['pending'] ?? 0 }}</strong><span>{{ __('pending') }}</span></div>
        <div><strong data-testid="stat-confirmed">{{ $counts['confirmed'] ?? 0 }}</strong><span>{{ __('confirmed') }}</span></div>
        <div><strong data-testid="stat-cancelled">{{ $counts['cancelled'] ?? 0 }}</strong><span>{{ __('cancelled') }}</span></div>
        <div><strong data-testid="stat-confirmed-value">{{ \App\Models\Booking::money($confirmedValue) }}</strong><span>{{ __('confirmed, upcoming') }}</span></div>
        <div><strong data-testid="stat-deposits-paid">{{ \App\Models\Booking::money($depositsPaid) }}</strong><span>{{ __('deposits paid') }}</span></div>
    </div>

    @php($max = max(1, collect($months)->max('income')))
    @php($now = end($months))
    <div class="revenue" data-testid="revenue-section">
        <div class="panel flat">
            <h2>{{ __('Monthly income') }}</h2>
            <p class="hint left" data-testid="revenue-this-month">{{ __('This month') }}: <strong>{{ \App\Models\Booking::money($now['income']) }}</strong> {{ __('confirmed') }} · <strong>{{ \App\Models\Booking::money($now['deposits']) }}</strong> {{ __('deposits paid') }}</p>
            <div class="bars">
                @foreach ($months as $m)
                    <div class="bar-row" data-testid="revenue-month-{{ $m['key'] }}">
                        <span class="bar-label">{{ $m['label'] }}</span>
                        <span class="bar-track"><span class="bar-fill" style="width: {{ round($m['income'] / $max * 100) }}%"></span></span>
                        <span class="bar-value">{{ \App\Models\Booking::money($m['income']) }}<small>{{ \App\Models\Booking::money($m['deposits']) }} {{ __('paid') }}</small></span>
                    </div>
                @endforeach
            </div>
            <p class="hint left">{{ __('Income counts confirmed bookings by check-in month. "Paid" is deposits marked paid that month.') }}</p>
        </div>
        <div class="panel flat" data-testid="top-villas">
            <h2>{{ __('Busiest villas') }}</h2>
            @forelse ($topVillas as $i => $v)
                <div class="admin-row" data-testid="top-villa-{{ $v->id }}">
                    <span><strong>{{ $i + 1 }}. {{ $v->name }}</strong><br><small class="hint">{{ __(':count bookings · :nights nights', ['count' => $v->bookings_count, 'nights' => $v->nights]) }}</small></span>
                    <span>{{ \App\Models\Booking::money($v->income) }}</span>
                </div>
            @empty
                <p class="hint left" data-testid="top-villas-empty">{{ __('No confirmed bookings yet.') }}</p>
            @endforelse
        </div>
    </div>

    <div class="tabs" data-testid="status-filter">
        <a href="{{ route('admin.dashboard') }}" class="{{ $status ? '' : 'on' }}" data-testid="filter-all">{{ __('All') }}</a>
        @foreach (\App\Models\Booking::STATUSES as $s)
            <a href="{{ route('admin.dashboard', ['status' => $s]) }}" class="{{ $status === $s ? 'on' : '' }}" data-testid="filter-{{ $s }}">{{ __(ucfirst($s)) }}</a>
        @endforeach
    </div>

    <div class="table-wrap">
        <table data-testid="bookings-table">
            <thead><tr><th>{{ __('Ref') }}</th><th>{{ __('Villa') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Guest') }}</th><th>{{ __('Guests') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($bookings as $b)
                <tr data-testid="booking-row-{{ $b->reference }}">
                    <td class="mono">{{ $b->reference }}</td>
                    <td>{{ $b->villa->name }}</td>
                    <td>{{ $b->check_in->translatedFormat('d M') }} → {{ $b->check_out->translatedFormat('d M Y') }}</td>
                    <td>
                        {{ $b->guest_name }}<br><small>{{ $b->phone }}@if ($b->email) · {{ $b->email }}@endif</small>
                        @if ($b->event_type || $b->notes)<br><small>{{ $b->event_type }}@if ($b->event_type && $b->notes) — @endif{{ $b->notes }}</small>@endif
                    </td>
                    <td>{{ $b->guests }}</td>
                    <td>{{ \App\Models\Booking::money($b->total_price) }}</td>
                    <td><span class="status {{ $b->status }}" data-testid="booking-row-status-{{ $b->reference }}">{{ __(ucfirst($b->status)) }}</span>
                        @if ($b->deposit_paid_at)<br><span class="status confirmed" data-testid="booking-row-deposit-{{ $b->reference }}">{{ __('Deposit :amount paid', ['amount' => \App\Models\Booking::money($b->deposit_amount)]) }}</span>
                            <form method="POST" action="{{ route('admin.bookings.deposit.undo', $b) }}" class="inline" onsubmit="return confirm('{{ __('Set this deposit back to unpaid?') }}')">
                                @csrf @method('DELETE')
                                <button class="mini" data-testid="booking-deposit-undo-{{ $b->reference }}">{{ __('Undo') }}</button>
                            </form>
                        @elseif ($b->canPayDeposit())<br><small data-testid="booking-row-deposit-{{ $b->reference }}">{{ __('Deposit :amount due', ['amount' => \App\Models\Booking::money($b->depositDue())]) }}</small>
                            @if ($b->deposit_proof_path)
                                <br><a href="{{ route('admin.bookings.proof', $b) }}" target="_blank" rel="noopener" class="mini gold" data-testid="booking-proof-link-{{ $b->reference }}">{{ __('View screenshot') }}</a>
                            @endif
                            <form method="POST" action="{{ route('admin.bookings.deposit', $b) }}" class="inline">
                                @csrf
                                <button class="mini confirmed" data-testid="booking-deposit-paid-{{ $b->reference }}">{{ __('Payment received, confirm') }}</button>
                            </form>
                        @endif
                    </td>
                    <td class="actions">
                        @foreach (['confirmed' => 'Confirm', 'cancelled' => 'Cancel', 'pending' => 'Set pending'] as $value => $label)
                            @if ($b->status !== $value && ! ($value === 'confirmed' && $b->canPayDeposit()))
                                <form method="POST" action="{{ route('admin.bookings.update', $b) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $value }}">
                                    <button class="mini {{ $value }}" data-testid="booking-{{ $value }}-{{ $b->reference }}">{{ __($label) }}</button>
                                </form>
                            @endif
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" data-testid="bookings-empty">{{ __('No bookings here yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">
        @if ($bookings->previousPageUrl())<a href="{{ $bookings->previousPageUrl() }}" data-testid="pager-prev">{{ __('← Newer') }}</a>@endif
        @if ($bookings->nextPageUrl())<a href="{{ $bookings->nextPageUrl() }}" data-testid="pager-next">{{ __('Older →') }}</a>@endif
    </div>
</section>
@endsection
