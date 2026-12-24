@extends('layouts.app')
@section('title', __('My account'))

@section('content')
<section class="section top" data-testid="account-page">
    <span class="eyebrow" data-testid="account-email">{{ $user->email }}</span>
    <h1 class="page-title" data-testid="account-name">{{ $user->name }}</h1>
    <h3 class="sub">{{ __('My bookings') }}</h3>
    <div class="table-wrap">
        <table data-testid="account-bookings-table">
            <thead><tr><th>{{ __('Booking reference') }}</th><th>{{ __('Villa') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($bookings as $b)
                <tr data-testid="account-booking-{{ $b->reference }}">
                    <td class="mono">{{ $b->reference }}</td>
                    <td>{{ $b->villa->displayName() }}</td>
                    <td>{{ $b->check_in->translatedFormat('d M Y') }} → {{ $b->check_out->translatedFormat('d M Y') }}</td>
                    <td>{{ \App\Models\Booking::money($b->total_price) }}</td>
                    <td>
                        <span class="status {{ $b->status }}">{{ __(ucfirst($b->status)) }}</span>
                        @if ($b->deposit_paid_at)<span class="status confirmed">{{ __('Deposit paid') }}</span>@endif
                    </td>
                    <td><a href="{{ route('bookings.show', $b->reference) }}" class="mini" data-testid="account-booking-open-{{ $b->reference }}">{{ __('Open') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" data-testid="account-bookings-empty">{{ __('You have no bookings yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <a href="{{ route('villas.index') }}" class="btn ghost" data-testid="account-browse-button">{{ __('Browse villas') }}</a>
</section>
@endsection
