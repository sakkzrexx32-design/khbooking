@extends('layouts.app')
@section('title', __('All villas'))

@section('content')
<section class="section top">
    <span class="eyebrow">{{ __(':count villas', ['count' => $villas->count()]) }}</span>
    <h1 class="page-title">{{ __('Party villas in Cambodia') }}</h1>
    <div class="grid" data-testid="villa-list">
        @forelse ($villas as $villa)
            @include('partials.villa-card')
        @empty
            <p class="muted" data-testid="villa-list-empty">{{ __('No villas listed yet.') }}</p>
        @endforelse
    </div>
</section>
@endsection
