@extends('layouts.app')
@section('title', __('Manage villas'))

@section('content')
<section class="section top">
    <span class="eyebrow">{{ __('Admin') }}</span>
    <div class="section-head">
        <h1 class="page-title">{{ __('Villas') }}</h1>
        <a href="{{ route('admin.villas.create') }}" class="btn" data-testid="add-villa-button">{{ __('Add villa') }}</a>
    </div>
    <div class="table-wrap">
        <table data-testid="admin-villas-table">
            <thead><tr><th>{{ __('Villa') }}</th><th>{{ __('Location') }}</th><th>{{ __('Price') }}</th><th>{{ __('Guests') }}</th><th>{{ __('Bookings') }}</th><th>{{ __('On site') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($villas as $villa)
                <tr data-testid="admin-villa-row-{{ $villa->slug }}">
                    <td>{{ $villa->name }}</td>
                    <td>{{ $villa->location }}</td>
                    <td>{{ \App\Models\Booking::money($villa->price_per_night) }}</td>
                    <td>{{ $villa->max_guests }}</td>
                    <td>{{ $villa->bookings_count }}</td>
                    <td><span class="status {{ $villa->is_active ? 'confirmed' : 'cancelled' }}">{{ $villa->is_active ? __('Shown') : __('Hidden') }}</span></td>
                    <td class="actions">
                        <a href="{{ route('admin.villas.edit', $villa) }}" class="mini" data-testid="edit-villa-{{ $villa->slug }}">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('admin.villas.destroy', $villa) }}" onsubmit="return confirm('{{ __('Delete this villa?') }}')">
                            @csrf @method('DELETE')
                            <button class="mini cancelled" data-testid="delete-villa-{{ $villa->slug }}">{{ __('Delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('No villas yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
