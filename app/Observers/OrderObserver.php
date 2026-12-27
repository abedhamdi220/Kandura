<?php

namespace App\Observers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Str;


class OrderObserver
{
   
    public function creating(Order $order): void
    {
       $order->order_number = 'KAN-' . now()->timestamp . '-' . Str::upper(Str::random(12)); 
    }


    public function updated(Order $order): void
    {
        if (!$order->invoice) {
            return;
        }

        if ($order->wasChanged(['grand_total', 'payment_status'])) {
            
            $invoiceData = [
                'total_amount' => $order->grand_total
            ];

            if ($order->payment_status === PaymentStatus::PAID) {
                $invoiceData['status'] = 'paid';
            } elseif ($order->payment_status === PaymentStatus::UNPAID) {
                $invoiceData['status'] = 'unpaid';
            }

            $order->invoice->update($invoiceData);
        }
    }

    
    public function deleted(Order $order): void
    {
        if ($order->invoice) {
            $order->invoice->delete();
        }
    }

  
    public function restored(Order $order): void
    {
        if ($order->invoice) {
            $order->invoice->restore();
        }
    }
}