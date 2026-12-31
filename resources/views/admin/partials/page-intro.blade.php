@php
    $introDate = $introDateValue ?? now();
    $introDateFormat = app()->getLocale() === 'ar'
        ? 'l، d F Y'
        : 'l, F j, Y';
@endphp

<section class="ka-admin-page-intro {{ !empty($hideOnPrint) ? 'd-print-none' : '' }}" aria-labelledby="{{ $id }}">
    <div class="ka-admin-page-intro__copy">
        <span class="ka-admin-page-intro__eyebrow">
            KANDURA ATELIER <span aria-hidden="true">/</span> ADMIN STUDIO
        </span>
        <h1 id="{{ $id }}">{{ $title }}</h1>
        @if (filled($description ?? null))
            <p>{{ $description }}</p>
        @endif
    </div>

    <div class="ka-admin-page-intro__actions">
        @if (isset($action['url'], $action['label']))
            <a href="{{ $action['url'] }}" class="btn btn-primary btn-sm">
                {{ $action['label'] }}
            </a>
        @endif
        @if (!empty($printAction))
            <button type="button" class="btn btn-primary btn-sm d-print-none" onclick="window.print()">
                {{ __('menu.Print') }}
            </button>
        @endif

        <div class="ka-admin-page-intro__meta">
            <span class="ka-admin-page-intro__meta-label">{{ __('menu.date') }}</span>
            <time datetime="{{ $introDate->toDateString() }}">
                {{ $introDate->translatedFormat($introDateFormat) }}
            </time>
        </div>
    </div>
</section>
