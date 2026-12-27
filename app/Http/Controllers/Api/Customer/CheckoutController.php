<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Services\Payment\StripePaymentConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class CheckoutController extends Controller
{
    public function __construct(
        protected StripePaymentConfirmationService $confirmationService
    ) {
        $secret = config('services.stripe.secret');

        if ($secret) {
            Stripe::setApiKey($secret);
        }
    }

    public function success(Request $request)
    {
        $sessionId = $request->query('session_id');

        if (!is_string($sessionId) || $sessionId === '') {
            return redirect()->route('home')->with('error', __('messages.session_id_missing'));
        }

        try {
            $session = Session::retrieve($sessionId);
            $order = $this->confirmationService->confirmPaidSession($session);

            return view('checkout.success', [
                'catName' => 'app',
                'title' => __('messages.order_success'),
                'breadcrumbs' => [__('messages.shop'), __('messages.checkout')],
                'order' => $order->id,
                'scrollspy' => 0,
                'simplePage' => 0,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Stripe checkout confirmation rejected.', [
                'session_id' => $sessionId,
                'exception' => $e,
            ]);

            return redirect()->route('checkout.cancel')
                ->with('error', __('messages.payment_process_error'));
        }
    }

    public function cancel()
    {
        return view('checkout.cancel')->with('error', __('messages.payment_canceled'));
    }
}
