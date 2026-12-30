@extends('layouts.app')

@section('styles')
    <link rel="stylesheet" href="{{ asset('plugins/src/table/datatable/datatables.css') }}">
    @vite(['resources/scss/light/assets/apps/invoice-list.scss'])
    @vite(['resources/scss/dark/assets/apps/invoice-list.scss'])
    @vite(['resources/scss/light/assets/pages/customer-list.scss'])
    @vite(['resources/scss/dark/assets/pages/customer-list.scss'])

@endsection

@section('content')
<div class="layout-px-spacing">
<section class="ka-admin-page-intro" aria-labelledby="ka-orders-title">
        <div class="ka-admin-page-intro__copy">
            <span class="ka-admin-page-intro__eyebrow">KANDURA ATELIER <span aria-hidden="true">/</span> ADMIN STUDIO</span>
            <h1 id="ka-orders-title">{{ __('menu.Orders Management') }}</h1>
            <p>{{ __('menu.orders_overview') }}</p>
        </div>
        <div class="ka-admin-page-intro__meta">
            <span class="ka-admin-page-intro__meta-label">{{ app()->getLocale() === 'ar' ? 'التاريخ' : 'Date' }}</span>
            <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l، d F Y') }}</time>
        </div>
    </section>

    <div class="row layout-top-spacing">
        <div class="col-12">
            <div class="widget-content widget-content-area br-8">

                {{-- Unified Filter Bar (Matched with Invoice List) --}}
                <form action="{{ route('admin.orders.index') }}" method="GET" id="filterForm" class="mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2 filter-bar">

                        {{-- Search Input --}}
                        <div class="filter-item input-with-icon flex-grow-1 ka-filter-search">
                            <span class="search-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            </span>
                            <input type="search" name="search" class="form-control filter-input" aria-label="{{ __('menu.Search Order, Name, Phone...') }}" placeholder="{{ __('menu.Search Order, Name, Phone...') }}" value="{{ request('search') }}">
                        </div>

                        {{-- Status Filter --}}
                        <div class="filter-item">
                            <select name="status" class="form-select filter-select" aria-label="{{ __('menu.All Status') }}" onchange="this.form.submit()">
                                <option value="">{{ __('menu.All Status') }}</option>
                                @foreach($statuses as $status)
                                <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>
                                    {{ ucfirst($status) }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Date From --}}
                        <div class="filter-item">
                            <input type="text" name="date_from" class="form-control filter-input flatpickr" aria-label="{{ __('menu.From Date') }}" value="{{ request('date_from') }}" placeholder="{{ __('menu.From Date') }}" onfocus="(this.type='date')" onblur="(this.type='text')">
                        </div>

                        {{-- Date To --}}
                        <div class="filter-item">
                            <input type="text" name="date_to" class="form-control filter-input flatpickr" aria-label="{{ __('menu.To Date') }}" value="{{ request('date_to') }}" placeholder="{{ __('menu.To Date') }}" onfocus="(this.type='date')" onblur="(this.type='text')">
                        </div>

                        {{-- Buttons --}}
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary filter-btn" type="submit">{{ __('menu.Filter') }}</button>
                            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary filter-btn">{{ __('menu.Reset') }}</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('menu.Order Number') }}</th>
                                <th>{{ __('menu.Customer') }}</th>
                                <th>{{ __('menu.Items') }}</th>
                                <th>{{ __('menu.Total') }}</th>
                                <th>{{ __('menu.Status') }}</th>
                                <th>{{ __('menu.Date') }}</th>
                                <th class="text-center">{{ __('menu.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                            <tr data-aos="fade-up" class="fade-in" data-aos-delay="{{ $loop->index * 50 }}">
                                <td>
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="fw-bold text-primary">
                                        {{ $order->formatted_order_number ?? '#'.$order->id }}
                                    </a>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold">{{ $order->customer->profile->name ?? __('menu.Unknown') }}</span>
                                            <span class="text-muted small">{{ $order->customer->phone }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-light-secondary">{{ $order->items_count }}</span></td>
                                <td><span class="fw-bold">{{ number_format($order->grand_total, 2) }}</span></td>
                                <td>
                                    @php
                                    $badgeClass = match($order->status->value ?? $order->status) {
                                        'pending' => 'badge-light-warning',
                                        'processing' => 'badge-light-info',
                                        'shipped' => 'badge-light-primary',
                                        'completed' => 'badge-light-success',
                                        'cancelled' => 'badge-light-danger',
                                        'refunded' => 'badge-light-purple',
                                        default => 'badge-light-secondary'
                                    };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($order->status->value ?? $order->status) }}</span>
                                </td>
                                <td>{{ $order->created_at->format('Y/m/d H:i') }}</td>
                                <td class="text-center">
                                    <div class="dropdown">
                                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink{{$order->id}}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="{{ __('menu.Action') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-more-horizontal text-muted">
                                                <circle cx="12" cy="12" r="1"></circle>
                                                <circle cx="19" cy="12" r="1"></circle>
                                                <circle cx="5" cy="12" r="1"></circle>
                                            </svg>
                                        </a>
                                        <div class="dropdown-menu" aria-labelledby="dropdownMenuLink{{$order->id}}">
                                            {{-- View --}}
                                            <a class="dropdown-item" href="{{ route('admin.orders.show', $order->id) }}">
                                                <i data-feather="eye" class="me-2 text-primary ka-icon-16"></i>
                                                {{ __('menu.View Details') }}
                                            </a>

                                            {{-- Delete (Enabled) --}}
                                            <form action="{{ route('admin.orders.destroy', $order->id) }}" method="POST" class="delete-item d-inline-block w-100" onsubmit="return confirm('{{ __('menu.Are you sure you want to delete this order?') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i data-feather="trash-2" class="me-2 ka-icon-16"></i>
                                                    {{ __('menu.Delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i data-feather="inbox" class="ka-empty-state-icon"></i>
                                        <p class="mt-2">{{ __('menu.No orders found') }}</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2 px-3 pb-3">
                    <div class="small text-muted">
                        {{ __('menu.showing_results', ['from' => $orders->firstItem() ?? 0, 'to' => $orders->lastItem() ?? 0, 'total' => $orders->total()]) }}
                    </div>
                    <div>
                        {{ $orders->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script type="module" src="{{ asset('plugins/src/global/vendors.min.js') }}"></script>
<script type="module" src="{{ asset('plugins/src/table/datatable/datatables.js') }}"></script>
<script>
    window.laravelData = {
        success: @json(session('success')),
        error: @json(session('error')),
        messages: {
            confirmTitle: @json(__('Are you sure?')),
            confirmText: @json(__('This action cannot be undone.')),
            confirmButton: @json(__('Yes, delete it!')),
            cancelButton: @json(__('Cancel'))
        }
    };

    document.addEventListener("DOMContentLoaded", function() {
        // Auto-submit logic for Search
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            let timer;
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    document.getElementById('filterForm').submit();
                }, 700);
            });
        }

        // Feather Icons Re-init
        if(typeof feather !== 'undefined') {
            feather.replace();
        }
    });
</script>
@vite(['resources/js/pages/customer-list.js'])
@endsection
