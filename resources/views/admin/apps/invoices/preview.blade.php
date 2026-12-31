@extends('layouts.app')

@section('styles')
@vite(['resources/scss/light/assets/apps/invoice-preview.scss'])
@vite(['resources/scss/dark/assets/apps/invoice-preview.scss'])

@endsection

@section('content')
<div class="row invoice layout-top-spacing layout-spacing" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
    <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
        <div class="doc-container">
            <div class="row">
                <div class="col-xl-9">
                    <div class="invoice-container">
                        <div class="invoice-inbox">
                            <div id="ct" class="">
                                <div class="invoice-00001">
                                    <div class="content-section">
                                        {{-- Header Section --}}
                                        <div class="inv--head-section inv--detail-section">
                                            <div class="row">
                                                <div class="col-sm-6 col-12 {{ app()->getLocale() == 'ar' ? 'ml-auto' : 'mr-auto' }}">
                                                    <div class="d-flex">
                                                        <img class="company-logo" src="{{ asset('assets/kandura-mark.svg') }}" alt="{{ __('menu.brand_name') }}">
                                                        <h3 class="in-heading align-self-center">{{ __('menu.brand_name') }}</h3>
                                                    </div>
                                                    @php
                                                        $companyEmail = config('mail.from.address');
                                                    @endphp
                                                    @if (filled($companyEmail) && !str_contains(strtolower($companyEmail), 'example.com'))
                                                        <p class="inv-email-address">{{ $companyEmail }}</p>
                                                    @endif
                                                </div>

                                                <div class="col-sm-6 {{ app()->getLocale() == 'ar' ? 'text-sm-start' : 'text-sm-end' }}">
                                                    {{-- Invoice Number: Priority to invoice_number, then order_number --}}
                                                    <p class="inv-list-number mt-sm-3 pb-sm-2 mt-4">
                                                        <span class="inv-title">{{ __('invoice.invoice') }} : </span>
                                                        <span class="inv-number">#{{ $invoice->invoice_number ?? $invoice->order->order_number ?? $invoice->id }}</span>
                                                    </p>

                                                    {{-- Issued Date: Priority to issued_at --}}
                                                    <p class="inv-created-date mt-sm-5 mt-3">
                                                        <span class="inv-title">{{ __('invoice.date') }} : </span>
                                                        <span class="inv-date">
                                                            {{ $invoice->issued_at ? $invoice->issued_at->translatedFormat('d F Y') : $invoice->created_at->translatedFormat('d F Y') }}
                                                        </span>
                                                    </p>

                                                    {{-- Status: Localized --}}
                                                    <p class="inv-due-date">
                                                        <span class="inv-title">{{ __('invoice.status') }} : </span>
                                                        <span class="inv-date">

                                                            {{ __('menu.' . ($invoice->status ?? 'pending')) }}
                                                        </span>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Customer Details --}}
                                        <div class="inv--detail-section inv--customer-detail-section">
                                            <div class="row">
                                                <div class="col-xl-8 col-lg-7 col-md-6 col-sm-4 align-self-center">
                                                    <p class="inv-to">{{ __('invoice.invoice_to') }}</p>
                                                </div>

                                                <div class="col-xl-8 col-lg-7 col-md-6 col-sm-4">

                                                    <p class="inv-customer-name">{{ $invoice->customer?->profile?->name ?? __('invoice.guest_customer') }}</p>

                                                    @if($invoice->order->address)
                                                        @php
                                                            $address = $invoice->order->address;
                                                            $city = $address->city;
                                                            $cityName = '';


                                                            if ($city) {

                                                                $nameData = $city->name;
                                                                if (is_string($nameData) && \Illuminate\Support\Str::isJson($nameData)) {
                                                                    $nameData = json_decode($nameData, true);
                                                                }


                                                                if (is_array($nameData)) {
                                                                    $cityName = $nameData[app()->getLocale()] ?? $nameData['en'] ?? '';
                                                                } else {
                                                                    $cityName = $nameData;
                                                                }
                                                            }
                                                        @endphp

                                                        <p class="inv-street-addr">

                                                            {{ $cityName }}


                                                            @if($address->street)
                                                                {{ $cityName ? '، ' : '' }}{{ $address->street }}
                                                            @endif
                                                        </p>
                                                    @endif

                                                    <p class="inv-email-address">
                                                       
                                                        @if($invoice->customer?->email)
                                                            {{ $invoice->customer->email }}<br>
                                                        @endif

                                                        @if($invoice->customer?->phone)
                                                            {{ $invoice->customer->phone }}
                                                        @endif

                                                        @if(!$invoice->customer?->email && !$invoice->customer?->phone)
                                                            -
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Items Table --}}
                                        <div class="inv--product-table-section">
                                            <div class="table-responsive">
                                                <table class="table">
                                                    <thead>
                                                        <tr>
                                                            <th scope="col">#</th>
                                                            <th scope="col">{{ __('invoice.design_item') }}</th>
                                                            <th class="{{ app()->getLocale() == 'ar' ? 'text-start' : 'text-end' }}" scope="col">{{ __('invoice.qty') }}</th>
                                                            <th class="{{ app()->getLocale() == 'ar' ? 'text-start' : 'text-end' }}" scope="col">{{ __('invoice.unit_price') }}</th>
                                                            <th class="{{ app()->getLocale() == 'ar' ? 'text-start' : 'text-end' }}" scope="col">{{ __('invoice.total') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($invoice->order->items as $index => $item)
                                                        <tr>
                                                            <td>{{ $index + 1 }}</td>
                                                            <td>{{ $item->design?->name ?? __('invoice.item') . ' #' . ($item->design_id ?? '-') }}</td>
                                                            <td class="{{ app()->getLocale() == 'ar' ? 'text-start' : 'text-end' }}">{{ $item->quantity }}</td>
                                                            <td class="{{ app()->getLocale() == 'ar' ? 'text-start' : 'text-end' }}">{{ number_format($item->unit_price, 2) }} {{ __('menu.currency_code') }}</td>
                                                            <td class="{{ app()->getLocale() == 'ar' ? 'text-start' : 'text-end' }}">{{ number_format($item->subtotal, 2) }} {{ __('menu.currency_code') }}</td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        {{-- Totals --}}
                                        <div class="inv--total-amounts">
                                            <div class="row mt-4">
                                                <div class="col-sm-5 col-12"></div>
                                                <div class="col-sm-7 col-12">
                                                    <div class="{{ app()->getLocale() == 'ar' ? 'text-sm-start' : 'text-sm-end' }}">
                                                        <div class="row">
                                                            <div class="col-sm-8 col-7">
                                                                <p>{{ __('invoice.designs_total') }} :</p>
                                                            </div>
                                                            <div class="col-sm-4 col-5">
                                                                <p>{{ number_format($invoice->order->designs_total, 2) }} {{ __('menu.currency_code') }}</p>
                                                            </div>

                                                            <div class="col-sm-8 col-7">
                                                                <p>{{ __('invoice.shipping') }} :</p>
                                                            </div>
                                                            <div class="col-sm-4 col-5">
                                                                <p>{{ number_format($invoice->order->shipping_cost, 2) }} {{ __('menu.currency_code') }}</p>
                                                            </div>

                                                            @if($invoice->order->discount_amount > 0)
                                                            <div class="col-sm-8 col-7">
                                                                <p class="discount-rate">{{ __('invoice.discount') }} :</p>
                                                            </div>
                                                            <div class="col-sm-4 col-5">
                                                                <p>-{{ number_format($invoice->order->discount_amount, 2) }} {{ __('menu.currency_code') }}</p>
                                                            </div>
                                                            @endif

                                                            @if($invoice->order->tax > 0)
                                                            <div class="col-sm-8 col-7">
                                                                <p>{{ __('invoice.tax') }} :</p>
                                                            </div>
                                                            <div class="col-sm-4 col-5">
                                                                <p>{{ number_format($invoice->order->tax, 2) }} {{ __('menu.currency_code') }}</p>
                                                            </div>
                                                            @endif

                                                            <div class="col-sm-8 col-7 grand-total-title mt-3">
                                                                <h4>{{ __('invoice.grand_total') }} : </h4>
                                                            </div>
                                                            <div class="col-sm-4 col-5 grand-total-amount mt-3">
                                                                <h4>{{ number_format($invoice->order->grand_total, 2) }} {{ __('menu.currency_code') }}</h4>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="inv--note">
                                            <div class="row mt-4">
                                                <div class="col-sm-12 col-12">
                                                    <p>{{ __('invoice.note') }}: {{$invoice->order->note ?? __('invoice.thanks') }}</p>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="col-xl-3">
                    <div class="invoice-actions-btn">
                        <div class="invoice-action-btn">
                            <div class="row">
                                {{-- <div class="col-xl-12 col-md-3 col-sm-6">

                                    <form action="{{ route('admin.invoice.send', $invoice->order->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-send w-100">{{ __('invoice.send_email') }}</button>
                                    </form>
                                </div> --}}
                                <div class="col-xl-12 col-md-3 col-sm-6 mt-2">
                                    <button class="btn btn-secondary btn-print action-print w-100" onclick="window.print()">{{ __('invoice.print') }}</button>
                                </div>
                                @if($invoice->order && !$invoice->order->trashed())
                                    <div class="col-xl-12 col-md-3 col-sm-6 mt-2">
                                        @php
                                            $hash = md5($invoice->order->created_at . $invoice->order->id);
                                        @endphp
                                        <a href="{{ route('admin.invoice.download.public', ['order' => $invoice->order->id, 'hash' => $hash]) }}" class="btn btn-success w-100" target="_blank">
                                            {{ __('menu.Download PDF') }}
                                        </a>
                                    </div>
                                @else
                                    <div class="col-12 mt-2">
                                        <p class="small text-muted mb-0">{{ __('invoice.archived_order_notice') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
