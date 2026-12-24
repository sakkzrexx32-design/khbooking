@extends('layouts.app')
@section('title', __('Admins'))

@section('content')
<section class="section top narrow">
    <span class="eyebrow">{{ __('Admin') }}</span>
    <h1 class="page-title">{{ __('Admins') }}</h1>
    <div class="panel flat" data-testid="admins-panel">
        <h2>{{ __('Current admins') }}</h2>
        @foreach ($admins as $a)
            <div class="admin-row" data-testid="admin-row-{{ $a->id }}">
                <span><strong>{{ $a->name }}</strong> · {{ $a->email }}</span>
                @if ($a->is(auth()->user()))
                    <span class="hint">{{ __('You') }}</span>
                @else
                    <form method="POST" action="{{ route('admin.admins.destroy', $a) }}" class="inline" onsubmit="return confirm('{{ __('Remove admin rights from :email?', ['email' => $a->email]) }}')">
                        @csrf @method('DELETE')
                        <button class="mini" data-testid="admin-remove-{{ $a->id }}">{{ __('Remove') }}</button>
                    </form>
                @endif
            </div>
        @endforeach

        @if ($pending)
            <h2>{{ __('Waiting to sign up') }}</h2>
            @foreach ($pending as $email)
                <div class="admin-row" data-testid="admin-invite-{{ $loop->index }}">
                    <span>{{ $email }}</span>
                    <form method="POST" action="{{ route('admin.admins.invite.destroy') }}" class="inline">
                        @csrf @method('DELETE')
                        <input type="hidden" name="email" value="{{ $email }}">
                        <button class="mini" data-testid="admin-invite-cancel-{{ $loop->index }}">{{ __('Cancel') }}</button>
                    </form>
                </div>
            @endforeach
        @endif

        <h2>{{ __('Add an admin') }}</h2>
        <form method="POST" action="{{ route('admin.admins.store') }}" data-testid="admin-add-form">
            @csrf
            @error('email')<div class="errors" data-testid="admin-add-error"><p>{{ $message }}</p></div>@enderror
            <label>{{ __('Email') }}
                <input type="email" name="email" required placeholder="name@gmail.com" data-testid="admin-add-email">
            </label>
            <p class="hint left">{{ __('If they already have an account they become an admin now. Otherwise they become an admin when they sign up with this email.') }}</p>
            <button class="btn full" data-testid="admin-add-button">{{ __('Add admin') }}</button>
        </form>
    </div>
</section>
@endsection
