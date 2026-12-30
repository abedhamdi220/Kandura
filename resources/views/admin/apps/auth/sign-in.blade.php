@extends('layouts.app')

@section('styles')
    @vite(['resources/scss/auth.scss'])


@endsection

@section('content')

<div class="login-card-wrapper">

    <div class="card-form-side">

        <div class="floating-lang">
            @if(app()->getLocale() == 'en')
                <a href="{{ route('language', 'ar') }}" class="lang-link">العربية <svg class="auth-inline-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"></path></svg></a>
            @else
                <a href="{{ route('language', 'en') }}" class="lang-link">English <svg class="auth-inline-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"></path></svg></a>
            @endif
        </div>

        <div class="brand-header">
            <div class="kandura-auth-brand" aria-label="Kandura Atelier Admin Studio">
                <span class="kandura-auth-mark" aria-hidden="true">K</span>
                <span class="kandura-auth-wordmark">
                    <strong>Kandura Atelier</strong>
                    <small>ADMIN STUDIO</small>
                </span>
            </div>
            <h1 class="brand-title">{{ __('messages.welcome_back') }}</h1>
            <p class="brand-subtitle">{{ __('messages.login_subtitle') ?? 'لوحة الإدارة المركزية لنظام كندورة' }}</p>
        </div>

        <form method="POST" action="{{ route('boxedSignIn') }}" action="{{ route('boxedSignIn') }}">
            @csrf
            <input type="hidden" name="device_name" value="{{ $device_name ?? request()->header('User-Agent') ?? 'web' }}">

            <div class="modern-input-group">
                <label class="visually-hidden" for="admin-email">{{ __('messages.email_address') }}</label>
                <input id="admin-email" type="email" name="email" class="modern-input" dir="ltr" autocomplete="username" inputmode="email" placeholder="{{ __('messages.email_address') }}" value="{{ old('email') }}" required autofocus>
                <svg class="input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg>
                @error('email')
                    <div class="text-danger small mt-1 ps-2">{{ $message }}</div>
                @enderror
            </div>

            <div class="modern-input-group">
                <label class="visually-hidden" for="admin-password">{{ __('messages.password') }}</label>
                <input id="admin-password" type="password" name="password" class="modern-input" dir="ltr" autocomplete="current-password" placeholder="{{ __('messages.password') }}" required>
                <svg class="input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                @error('password')
                    <div class="text-danger small mt-1 ps-2">{{ $message }}</div>
                @enderror
            </div>

            <div class="extra-options">
                <div class="form-check custom-checkbox">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label text-muted" for="remember">
                        {{ __('messages.remember_me') }}
                    </label>
                </div>
                <!-- Password reset is not currently implemented for admin accounts. -->
            </div>

            <button type="submit" class="btn-luxury">
                {{ __('messages.sign_in') }} <svg class="auth-arrow-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"></path></svg>
            </button>

            <div class="text-center mt-4">
                <span class="auth-footer text-muted small">© {{ date('Y') }} {{ __("messages.kandura_system") }}</span>
            </div>
        </form>
    </div>

    <div class="card-visual-side">

        <img src="{{ asset('assets/img/ChatGPT Image Feb 1, 2026, 06_07_48 PM.png') }}" alt="Kandura Identity" class="visual-image">

        <div class="visual-overlay">
            <div class="quote-box">
                <h2 class="auth-quote-title fw-bold text-white mb-2">{{ __("messages.heritage_authenticity") }}.<br><span class="auth-quote-accent">{{ __("messages.modern_touch") }}.</span></h2>
                <p class="text-white-50 mb-0">{{ __("messages.auth_description") }}</p>
            </div>
        </div>
    </div>

</div>

@endsection

