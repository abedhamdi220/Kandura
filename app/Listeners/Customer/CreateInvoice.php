<?php

namespace App\Listeners\Customer;

use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\Invoice;
use App\Enums\PaymentStatus;
use App\Enums\PermissionsEnum;
use Illuminate\Support\Facades\Log;

class CreateInvoice
{
    public function handle(OrderCreated $event): void
    {
        // Reload the order because wallet payment can complete before the
        // after-commit OrderCreated listener runs.
        $order = Order::query()->with('customer')->findOrFail($event->order->id);
        $customer = $order->customer;

        if ($customer && $customer->can(PermissionsEnum::CUST_INVOICES_VIEW_OWN)) {
            // Update-or-create makes dispatch retries idempotent and uses the
            // latest persisted payment state rather than the stale event model.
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
    }
}
