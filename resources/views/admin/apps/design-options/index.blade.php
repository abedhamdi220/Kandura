@extends('layouts.app')

@section('styles')
    {{-- استدعاء ملفات الستايل الخاصة بتصميم المتجر للحصول على شكل البطاقات --}}

    @vite(['resources/scss/light/assets/pages/customer-list.scss'])
    @vite(['resources/scss/dark/assets/pages/customer-list.scss'])

@endsection

@section('content')
<div class="layout-px-spacing kandura-design-options-catalogue">
    <div class="middle-content container-xxl p-0">

<section class="ka-admin-page-intro" aria-labelledby="ka-design-options-title">
        <div class="ka-admin-page-intro__copy">
            <span class="ka-admin-page-intro__eyebrow">KANDURA ATELIER <span aria-hidden="true">/</span> ADMIN STUDIO</span>
            <h1 id="ka-design-options-title">{{ $title ?? __('menu.Design Options') }}</h1>
            <p>{{ __('menu.design_options_overview') }}</p>
        </div>
        <div class="ka-admin-page-intro__meta">
            <span class="ka-admin-page-intro__meta-label">{{ app()->getLocale() === 'ar' ? 'التاريخ' : 'Date' }}</span>
            <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l، d F Y') }}</time>
            <a href="{{ route('admin.design-options.create') }}" class="btn btn-primary btn-sm">{{ __('menu.Create New') }}</a>
        </div>
    </section>

        <!-- Filter Section (Unified Style) -->
        <div class="widget-content widget-content-area br-8 mb-4">
            <form action="{{ route('admin.design-options.index') }}" method="GET" id="filterForm">
                <div class="filter-bar d-flex align-items-center flex-wrap gap-2">

                    {{-- Search with Icon --}}
                    <div class="filter-item filter-item--search input-with-icon flex-grow-1">
                        <span class="search-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </span>
                        <input type="text" name="search" class="form-control filter-input" value="{{ request('search') }}" placeholder="{{ __('menu.Search') }}...">
                    </div>

                    {{-- Type Filter --}}
                    <div class="filter-item filter-item--type">
                        <select name="type" class="form-select filter-select" onchange="this.form.submit()">
                            <option value="">{{ __('menu.All Types') }}</option>
                            @foreach($types as $type)
                                <option value="{{ $type->value }}" {{ request('type') == $type->value ? 'selected' : '' }}>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Per Page Filter --}}
                    <div class="filter-item filter-item--page-size">
                        <select name="per_page" class="form-select filter-select" onchange="this.form.submit()">
                            @foreach([12, 25, 50] as $count)
                                <option value="{{ $count }}" {{ request('per_page') == $count ? 'selected' : '' }}>{{ $count }} {{ __('menu.results') }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="d-flex gap-2 ms-auto">
                        <button type="submit" class="btn btn-outline-primary filter-btn">{{ __('menu.Filter') }}</button>
                        <a href="{{ route('admin.design-options.index') }}" class="btn btn-outline-secondary filter-btn">{{ __('menu.Reset') }}</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Grid Cards Section -->
        <div class="row">
            @forelse($Options as $option)
            <div class="col-xxl-2 col-xl-3 col-lg-3 col-md-4 col-sm-6 mb-4" data-aos="fade-up" data-aos-delay="{{ $loop->index * 20 }}">
                <a class="card design-option-card h-100" href="{{ route('admin.design-options.edit', $option->id) }}">

                    {{-- Badge for Type --}}
                    <span class="badge badge-primary">{{ $option->type->label() }}</span>

                    {{-- Image Handling --}}
                    @if($option->media)
                        <img src="{{ $option->image_url }}" class="card-img-top" alt="{{ $option->name }}" onerror="this.onerror=null; this.src='{{ asset('assets/kandura-mark.svg') }}'">
                    @else
                        <img src="{{ asset('assets/kandura-mark.svg') }}" class="card-img-top" alt="Image unavailable">
                    @endif

                    <div class="card-footer">
                        <div class="row align-items-center">
                            <div class="col-12 mb-2">
                                <b class="text-truncate d-block" title="{{ $option->name }}">{{ $option->name }}</b>
                                @php
                                    $englishOptionName = $option->getTranslation('name', 'en');
                                @endphp
                                @if($englishOptionName !== $option->name)
                                    <small class="text-muted d-block text-truncate">{{ $englishOptionName }}</small>
                                @endif
                            </div>

                            <div class="col-7">
                                <div class="badge--group d-flex align-items-center">
                                    @if($option->is_active)
                                        <div class="badge badge-success badge-dot me-1"></div>
                                        <span class="small text-success">{{ __('menu.active') }}</span>
                                    @else
                                        <div class="badge badge-danger badge-dot me-1"></div>
                                        <span class="small text-danger">{{ __('menu.inactive') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-5 text-end">
                                <span class="text-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-edit"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            @empty
            <div class="col-12 text-center p-5">
                <div class="alert alert-light-warning d-inline-block px-5">
                    {{ __('menu.No Design Options Found') }}
                </div>
            </div>
            @endforelse
        </div>

        <!-- Pagination Section -->
        <div class="row mb-5">
            <div class="col-12 mt-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="text-muted small">
                        @if($Options->total() > 0)
                            @php
                                $from = ($Options->currentPage() - 1) * $Options->perPage() + 1;
                                $to = min($Options->currentPage() * $Options->perPage(), $Options->total());
                            @endphp
                            {{ __('menu.showing_results', ['from' => $from, 'to' => $to, 'total' => $Options->total()]) }}
                        @endif
                    </div>
                    <div>
                        {{ $Options->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (window.AOS) {
            window.AOS.init({ duration: 800, once: true });
        }

        window.laravelData = {
            success: @json(session('success')),
            error: @json(session('error'))
        };

        if (window.laravelData.success) {
            if (window.Swal) {
                window.Swal.fire({ icon: 'success', title: 'Success', text: window.laravelData.success, timer: 2000, showConfirmButton: false });
            } else {
                window.alert(window.laravelData.success);
            }
        }

        if (window.laravelData.error) {
            if (window.Swal) {
                window.Swal.fire({ icon: 'error', title: 'Error', text: window.laravelData.error });
            } else {
                window.alert(window.laravelData.error);
            }
        }
    });
</script>
@endsection
