<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('invoice.invoice') }} #{{ $order->invoice?->invoice_number ?? $order->order_number }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.7;
            color: #34231e;
            background: #ffffff;
            direction: {{ app()->getLocale()=='ar'? 'rtl': 'ltr' }};
            text-align: {{ app()->getLocale()=='ar'? 'right': 'left' }};
        }

        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 28px;
            border: 1px solid #e7dfd2;
            background: #fdfcfb;
        }

        .brand-cell {
            vertical-align: middle !important;
        }

        .brand-mark {
            display: inline-block;
            width: 32px;
            height: 32px;
            margin-inline-end: 9px;
            border-radius: 50%;
            background: #d4af37;
            color: #ffffff;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 16px;
            font-weight: bold;
            line-height: 32px;
            text-align: center;
            vertical-align: middle;
        }

        .brand-name {
            display: inline-block;
            color: #2a1a17;
            font-size: 21px;
            font-weight: bold;
            vertical-align: middle;
        }

        .invoice-meta {
            padding: 12px;
            border: 1px solid #eee5d8;
            background: #f5f0e8;
        }

        .header-table,
        .items-table {
            width: 100%;
            line-height: inherit;
            border-collapse: collapse;
        }

        .header-table td {
            padding: 5px;
            vertical-align: top;
        }

        .right {
            text-align: {{ app()->getLocale()=='ar'? 'left': 'right' }};
        }

        .title {
            font-size: 24px;
            font-weight: bold;
            color: #2a1a17;
        }

        .items-table {
            border: 1px solid #e7dfd2;
        }

        .items-table th {
            background: #2a1a17;
            border-bottom: 2px solid #d4af37;
            color: #ffffff;
            font-weight: bold;
            padding: 11px 10px;
        }

        .items-table td {
            border-bottom: 1px solid #eee7dc;
            padding: 10px;
            color: #34231e;
        }

        .items-table tbody tr:nth-child(even) {
            background: #faf7f1;
        }

        .totals-cell {
            width: 50%;
            padding: 15px;
            border: 1px solid #e7dfd2;
            background: #f5f0e8;
            color: #34231e;
        }

        .grand-total {
            margin: 7px 0 0;
            padding-top: 9px;
            border-top: 1px solid #d4af37;
            color: #2a1a17;
            font-size: 17px;
            font-weight: bold;
        }

    </style>
</head>
<body>
    <div class="invoice-box">
        <table class="header-table">
            <tr>
                <td class="brand-cell">
                    <span class="brand-mark">K</span>
                    <span class="brand-name">{{ __('menu.brand_name') }}</span>
                </td>
                <td class="right">
                   
                    {{ __('invoice.invoice') }} #: {{ $order->invoice?->invoice_number ?? $order->order_number ?? $order->id }}<br>
                    {{ __('invoice.date') }}: {{ $order->created_at->format('M d, Y') }}<br>
                    {{ __('invoice.status') }}: {{ $order->payment_status }}
                </td>
            </tr>
            <tr>
                <td>
                    <strong>{{ __('invoice.bill_to') }}:</strong><br>

                    {{ $order->customer?->profile?->name ?? __('invoice.guest_customer') }}<br>
                    {{ $order->customer?->phone }}
                </td>
                <td class="right">
                    <strong>{{ __('invoice.total_due') }}:</strong><br>

                    {{ number_format($order->grand_total, 2) }} AED
                </td>
            </tr>
        </table>

        <br><br>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }}">{{ __('invoice.item') }}</th>
                    <th class="right">{{ __('invoice.unit_price') }}</th>
                    <th class="right">{{ __('invoice.qty') }}</th>
                    <th class="right">{{ __('invoice.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>

                    <td>{{ $item->design?->name ?? __('invoice.item') . ' #' . $item->design_id }}</td>
                    <td class="right">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ number_format($item->subtotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <br>

        <table class="header-table">
            <tr>
                <td></td>
                <td class="right totals-cell">
                    {{ __('invoice.subtotal') }}: {{ number_format($order->designs_total, 2) }}<br>
                    {{ __('invoice.shipping') }}: {{ number_format($order->shipping_cost, 2) }}<br>
                    @if($order->discount_amount > 0)
                    {{ __('invoice.discount') }}: -{{ number_format($order->discount_amount, 2) }}<br>
                    @endif
                    {{ __('invoice.tax') }}: {{ number_format($order->tax, 2) }}<br>
                    <h3 class="grand-total">{{ __('invoice.grand_total') }}: {{ number_format($order->grand_total, 2) }}</h3>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
