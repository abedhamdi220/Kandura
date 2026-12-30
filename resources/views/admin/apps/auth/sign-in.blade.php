@extends('layouts.app')

@section('styles')
    @vite(['resources/scss/auth.scss'])
@endsection

@section('content')
<main class="login-card-wrapper" aria-labelledby="admin-login-title">
    <div class="login-card-shadow" aria-hidden="true"></div>

    <section class="card-form-side">
        <div class="auth-card-ornament" aria-hidden="true">
            <span class="auth-card-thread"></span>
            <span class="auth-card-seal"></span>
        </div>

        <div class="floating-lang">
            @if(app()->getLocale() == 'en')
                <a href="{{ route('language', 'ar') }}" class="lang-link">
                    العربية
                    <svg class="auth-inline-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"></path></svg>
                </a>
            @else
                <a href="{{ route('language', 'en') }}" class="lang-link">
                    English
                    <svg class="auth-inline-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"></path></svg>
                </a>
            @endif
        </div>

        <header class="brand-header">
            <div class="kandura-auth-brand" aria-label="Kandura Atelier Admin Studio">
                <span class="kandura-auth-mark" aria-hidden="true">K</span>
                <span class="kandura-auth-wordmark">
                    <strong>Kandura Atelier</strong>
                    <small>ADMIN STUDIO</small>
                </span>
            </div>

            <h1 id="admin-login-title" class="brand-title">{{ __('messages.welcome_back') }}</h1>
            <p class="brand-subtitle">{{ __('messages.login_subtitle') ?? 'لوحة الإدارة المركزية لنظام كندورة' }}</p>
        </header>

        <form method="POST" action="{{ route('boxedSignIn') }}" class="admin-login-form">
            @csrf
            <input type="hidden" name="device_name" value="{{ $device_name ?? request()->header('User-Agent') ?? 'web' }}">

            <div class="modern-input-group">
                <label class="visually-hidden" for="admin-email">{{ __('messages.email_address') }}</label>
                <input
                    id="admin-email"
                    type="email"
                    name="email"
                    class="modern-input"
                    dir="ltr"
                    autocomplete="username"
                    inputmode="email"
                    placeholder="{{ __('messages.email_address') }}"
                    value="{{ old('email') }}"
                    @error('email') aria-invalid="true" @enderror
                    required
                    autofocus
                >
                <svg class="input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg>
                @error('email')
                    <div class="text-danger small mt-2 px-1" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="modern-input-group">
                <label class="visually-hidden" for="admin-password">{{ __('messages.password') }}</label>
                <input
                    id="admin-password"
                    type="password"
                    name="password"
                    class="modern-input"
                    dir="ltr"
                    autocomplete="current-password"
                    placeholder="{{ __('messages.password') }}"
                    @error('password') aria-invalid="true" @enderror
                    required
                >
                <svg class="input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                @error('password')
                    <div class="text-danger small mt-2 px-1" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="extra-options">
                <label class="remember-option" for="remember">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span>{{ __('messages.remember_me') }}</span>
                </label>
                {{-- Password reset is not currently implemented for admin accounts. --}}
            </div>

            <button type="submit" class="btn-luxury">
                <span>{{ __('messages.sign_in') }}</span>
                <svg class="auth-arrow-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"></path></svg>
            </button>

            <p class="auth-footer text-muted">
                © {{ date('Y') }} {{ __('messages.kandura_system') }}
            </p>
        </form>
    </section>
</main>
@endsection
