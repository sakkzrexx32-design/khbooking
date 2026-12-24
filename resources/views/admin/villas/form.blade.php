@extends('layouts.app')
@section('title', $villa->exists ? __('Edit villa') : __('Add villa'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">{{ __('Admin') }}</span>
    <h1 class="page-title">{{ $villa->exists ? __('Edit villa') : __('Add villa') }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ $villa->exists ? route('admin.villas.update', $villa) : route('admin.villas.store') }}" class="panel flat" data-testid="villa-form">
        @csrf
        @if ($villa->exists) @method('PUT') @endif
        @if ($errors->any())
            <div class="errors" data-testid="villa-form-errors">@foreach (array_unique($errors->all()) as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <label>{{ __('Name') }}<input type="text" name="name" value="{{ old('name', $villa->name) }}" required data-testid="villa-form-name"></label>
        <label>{{ __('Name in Khmer (optional)') }}<input type="text" name="name_km" value="{{ old('name_km', $villa->name_km) }}" data-testid="villa-form-name-km"></label>
        <label>{{ __('Location') }}<input type="text" name="location" value="{{ old('location', $villa->location) }}" required data-testid="villa-form-location"></label>
        <div class="row">
            <label>{{ __('Price per night (USD)') }}<input type="number" step="0.01" min="1" name="price_per_night" value="{{ old('price_per_night', $villa->price_per_night) }}" required data-testid="villa-form-price"></label>
            <label>{{ __('Max guests') }}<input type="number" min="1" name="max_guests" value="{{ old('max_guests', $villa->max_guests) }}" required data-testid="villa-form-max-guests"></label>
            <label>{{ __('Bedrooms') }}<input type="number" min="1" name="bedrooms" value="{{ old('bedrooms', $villa->bedrooms) }}" required data-testid="villa-form-bedrooms"></label>
        </div>
        <div class="row">
            <label>{{ __('Friday & Saturday night price (optional)') }}<input type="number" step="0.01" min="1" name="weekend_price" value="{{ old('weekend_price', $villa->weekend_price) }}" data-testid="villa-form-weekend-price"></label>
            <label>{{ __('Public holiday night price (optional)') }}<input type="number" step="0.01" min="1" name="holiday_price" value="{{ old('holiday_price', $villa->holiday_price) }}" data-testid="villa-form-holiday-price"></label>
        </div>
        <p class="hint left">{{ __('Leave empty to charge the normal price. Holiday dates are set under Settings.') }}</p>
        <label>{{ __('Upload photos (JPG, PNG or WebP, up to 5 MB each, 10 at a time)') }}
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-testid="villa-form-photos">
        </label>
        <label>{{ __('Cover photo link (optional, shown first)') }}<input type="url" name="image_url" value="{{ old('image_url', $villa->image_url) }}" data-testid="villa-form-image-url"></label>
        <label>{{ __('Amenities (comma separated)') }}<input type="text" name="amenities" value="{{ old('amenities', $villa->amenities) }}" data-testid="villa-form-amenities"></label>
        <label>{{ __('Description') }}<textarea name="description" rows="5" required data-testid="villa-form-description">{{ old('description', $villa->description) }}</textarea></label>
        <label>{{ __('Description in Khmer (optional)') }}<textarea name="description_km" rows="5" data-testid="villa-form-description-km">{{ old('description_km', $villa->description_km) }}</textarea></label>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $villa->is_active)) data-testid="villa-form-active"> {{ __('Show on the website') }}</label>
        <button class="btn full" data-testid="villa-form-submit">{{ __('Save villa') }}</button>
    </form>

    @if ($villa->exists)
        <h3 class="sub">{{ __('Uploaded photos') }}</h3>
        <div class="photo-admin" data-testid="villa-photo-list">
            @forelse ($villa->photos as $photo)
                <div class="photo-item" data-testid="villa-photo-{{ $photo->id }}">
                    <img src="{{ $photo->url() }}" alt="{{ $photo->original_filename }}" loading="lazy">
                    <form method="POST" action="{{ route('admin.photos.destroy', $photo) }}" onsubmit="return confirm('{{ __('Remove this photo?') }}')">
                        @csrf @method('DELETE')
                        <button class="mini cancelled" data-testid="remove-photo-{{ $photo->id }}">{{ __('Remove') }}</button>
                    </form>
                </div>
            @empty
                <p class="muted" data-testid="villa-photo-empty">{{ __('No uploaded photos yet.') }}</p>
            @endforelse
        </div>
    @endif
</section>
@endsection
