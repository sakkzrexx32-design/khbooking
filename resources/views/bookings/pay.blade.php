@extends('layouts.app')
@section('title', __('Pay deposit'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">ABA PayWay</span>
    <h1 class="page-title">{{ __('Taking you to the secure payment page…') }}</h1>
    <form id="payway" method="POST" action="{{ $action }}" enctype="multipart/form-data" data-testid="payway-form">
        @foreach ($fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <button class="btn" data-testid="payway-continue-button">{{ __('Continue to payment') }}</button>
    </form>
</section>
<script>document.getElementById('payway').submit();</script>
@endsection
