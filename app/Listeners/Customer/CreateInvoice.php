<?php

namespace App\Listeners\Customer;

use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\Invoice;
use App\Enums\PaymentStatus;
use App\Enums\PermissionsEnum;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CreateInvoice
{
    public function handle(OrderCreated $event): void
    {
        DB::transaction(function () use ($event): void {
            // Serialize invoice creation/retries for the same order. The
            // order row is the stable lock because invoices are one-per-order.
            // Reload under the lock so a wallet/Stripe payment committed before
            // this after-commit listener is reflected in the invoice.
            $order = Order::query()
                ->with('customer')
                ->lockForUpdate()
                ->findOrFail($event->order->id);

            $customer = $order->customer;

            if ($customer && $customer->can(PermissionsEnum::CUST_INVOICES_VIEW_OWN)) {
                Invoice::updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'customer_id' => $order->customer_id,
                        'total_amount' => $order->grand_total,
                        'status' => $order->payment_status instanceof PaymentStatus
                            ? $order->payment_status->value
                            : (string) $order->payment_status,
                    ]
                );
            } else {
                Log::info("Invoice creation skipped for Order #{$order->id} due to customer permissions.");
            }
        }, 3);
    }
}
