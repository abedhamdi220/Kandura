@extends('layouts.app')

@section('styles')
    <link rel="stylesheet" href="{{asset('plugins/src/flatpickr/flatpickr.css')}}">
    @vite(['resources/scss/light/plugins/flatpickr/custom-flatpickr.scss'])
    @vite(['resources/scss/dark/plugins/flatpickr/custom-flatpickr.scss'])
    @vite(['resources/scss/light/assets/apps/invoice-add.scss'])
    @vite(['resources/scss/dark/assets/apps/invoice-add.scss'])
    {{-- إضافة مكتبة SweetAlert --}}
    @endsection

@section('content')
<div class="layout-px-spacing kandura-admin-wallet-action-form">
    <div class="middle-content container-xxl p-0">
@include('admin.partials.page-intro', [
    'id' => 'ka-wallet-deposit-title',
    'title' => __('menu.Wallet Deposit'),
    'description' => __('menu.customer') . ': ' . ($customer->profile?->name ?? $customer->phone),
    'action' => [
        'url' => route('admin.wallet.index'),
        'label' => __('menu.Back'),
    ],
])
        <div class="row layout-top-spacing">
            <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
                <div class="doc-container">

                    {{-- عرض رسائل الخطأ العامة إن وجدت --}}
                    @if(session('error'))
                        <div class="alert alert-danger mb-4" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    {{-- إزالة onsubmit من هنا ومعالجته في السكربت بالأسفل --}}
                    <form id="depositForm" action="{{ route('admin.wallet.deposit') }}" method="POST">
                        @csrf
                        <input type="hidden" name="customer_id" value="{{ $customer->id }}">

                        <div class="row">
                            <div class="col-xl-9">
                                <div class="invoice-content">
                                    <div class="invoice-detail-body p-4">
                                        <div class="customer-card mb-4">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar avatar-xl me-3">
                                                    <img src="{{ $customer->profile?->avatar_url ?? Vite::asset('resources/images/profile-12.jpeg') }}" alt="{{ $customer->profile?->name ?? __('menu.Unknown') }}" class="rounded-circle border border-success p-1">
                                                </div>
                                                <div>
                                                    <h5 class="mb-0 fw-bold">{{ $customer->profile?->name ?? __('menu.Unknown') }}</h5>
                                                    <p class="mb-0 text-muted">{{ $customer->phone }} | <span class="badge badge-light-dark">ID: #{{ $customer->id }}</span></p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="invoice-detail-header">
                                            <div class="row g-4">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="amount" class="form-label fw-bold">{{ __('menu.Deposit to') }}</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text bg-success text-white border-0 ka-wallet-currency-label" aria-hidden="true">{{ __('menu.currency_code') }}</span>
                                                            {{-- Keep the browser minimum aligned with the server-side 1 AED rule. --}}
                                                            <input type="number" step="0.01" min="1" class="form-control" id="amount" name="amount" placeholder="0.00" required @error('amount') aria-describedby="amount-error" @enderror>
                                                        </div>
                                                        @error('amount') <div id="amount-error" class="text-danger mt-1 small" role="alert">{{ $message }}</div> @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="description" class="form-label fw-bold">{{ __('menu.description_optional') }}</label>
                                                        <input type="text" class="form-control" id="description" name="description" placeholder="{{ __('menu.reason_for_deposit') }}" @error('description') aria-describedby="description-error" @enderror>
                                                        @error('description') <div id="description-error" class="text-danger mt-1 small" role="alert">{{ $message }}</div> @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3">
                                <div class="invoice-actions">
                                    <div class="invoice-action-currency mb-4 text-center p-3 bg-light rounded shadow-sm">
                                        <div class="form-group mb-0">
                                            <label class="form-label text-muted small text-uppercase fw-bold">{{ __('menu.current_balance') }}</label>
                                            <div class="h3 text-success fw-bold mb-0 ka-wallet-balance-amount">{{ number_format($customer->wallet->balance ?? 0, 2) }} {{ __('menu.currency_code') }}</div>
                                        </div>
                                    </div>

                                    <div class="invoice-actions-btn">
                                        <div class="invoice-action-btn">
                                            <button type="submit" id="submitBtn" class="btn btn-success btn-send w-100 py-3 mb-3 shadow">
                                                <span class="btn-text-content">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-plus-circle me-2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                                                    {{ __('menu.complete_deposit') }}
                                                </span>
                                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                            </button>
                                            <a href="{{ route('admin.wallet.index') }}" class="btn btn-outline-secondary w-100 py-2">{{ __('menu.back_to_list') }}</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    // التعامل مع النموذج بشكل آمن
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('depositForm');
        const btn = document.getElementById('submitBtn');
        if (!form || !btn) return;

        const spinner = btn.querySelector('.spinner-border');
        const btnText = btn.querySelector('.btn-text-content');
        if (!spinner || !btnText) return;

        const sessionError = @json(session('error'));
        const validationErrors = @json($errors->all());

        if (sessionError) {
            if (window.Swal) {
                window.Swal.fire({ icon: 'error', title: 'Error', text: sessionError });
            } else {
                window.alert(sessionError);
            }
        }

        if (validationErrors.length) {
            const validationMessage = validationErrors.join('\n');
            if (window.Swal) {
                window.Swal.fire({ icon: 'warning', title: 'Validation Error', text: validationMessage });
            } else {
                window.alert(validationMessage);
            }
        }

        form.addEventListener('submit', function(e) {
            // التحقق من صحة النموذج (HTML5 validation)
            if (!form.checkValidity()) {
                // إذا كان غير صالح، لا نفعل شيئاً ونترك المتصفح يعرض الأخطاء
                return;
            }

            // نمنع تعطيل الزر فوراً حتى لا يلغي المتصفح عملية الإرسال
            // نستخدم setTimeout لضمان أن طلب الإرسال قد تم تسجيله
            const isConfirmed = window.confirm(@json(__('menu.Are you sure you want to proceed with this deposit?')));

            if(!isConfirmed) {
                e.preventDefault();
                return;
            }

            // تأثيرات بصرية
            setTimeout(() => {
                btn.disabled = true;
                btn.classList.add('disabled');
                btnText.classList.add('d-none');
                spinner.classList.remove('d-none');
            }, 50);
        });
    });
</script>
@endsection
