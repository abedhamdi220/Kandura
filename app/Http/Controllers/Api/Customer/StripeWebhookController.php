<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Services\Payment\StripePaymentConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __construct(
        protected StripePaymentConfirmationService $confirmationService
    ) {}

    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');

        if (!$endpointSecret) {
            Log::critical('Stripe webhook secret is not configured.');
            return response()->json(['error' => 'Webhook is not configured.'], 500);
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $endpointSecret);
        } catch (SignatureVerificationException $e) {
            Log::error('Stripe webhook signature verification failed.', [
                'exception' => $e,
            ]);

            return response()->json(['error' => __('messages.invalid_signature')], 400);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => __('messages.invalid_payload')], 400);
        }

        try {
            switch ($event->type) {
                case 'checkout.session.completed':
                case 'checkout.session.async_payment_succeeded':
                    $session = $event->data->object;

                    if (($session->payment_status ?? null) === 'paid') {
                        $order = $this->confirmationService->confirmPaidSession($session);

                        Log::info('Stripe payment confirmed.', [
                            'event_id' => $event->id,
                            'order_id' => $order->id,
                        ]);
                    } else {
                        Log::info('Stripe checkout session completed but is not paid yet.', [
                            'event_id' => $event->id,
                            'session_id' => $session->id ?? null,
                        ]);
                    }
                    break;

                case 'checkout.session.expired':
                    $order = $this->confirmationService->expireUnpaidSession($event->data->object);

                    Log::info('Stripe Checkout session expired.', [
                        'event_id' => $event->id,
                        'order_id' => $order->id,
                        'session_id' => $event->data->object->id ?? null,
                    ]);
                    break;

                case 'payment_intent.payment_failed':
                    Log::warning('Stripe payment intent failed.', [
                        'event_id' => $event->id,
                        'payment_intent_id' => $event->data->object->id ?? null,
                    ]);
                    break;

                default:
                    Log::info('Received unhandled Stripe event.', [
                        'event_id' => $event->id,
                        'event_type' => $event->type,
                    ]);
            }
        } catch (\Throwable $e) {
            Log::error('Stripe webhook processing failed.', [
                'event_id' => $event->id ?? null,
                'event_type' => $event->type ?? null,
                'exception' => $e,
            ]);

            // Return a non-2xx response so Stripe can retry transient failures.
            return response()->json(['error' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['status' => 'success']);
    }
}
