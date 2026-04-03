<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessStripeCheckoutSession;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // Validate webhook secret is configured
        $webhookSecret = config('services.stripe.webhook_secret');
        if (empty($webhookSecret)) {
            Log::critical('Stripe webhook secret is not configured', [
                'ip' => $request->ip(),
            ]);

            throw new \RuntimeException('Stripe webhook secret is not configured. Please set STRIPE_WEBHOOK_SECRET in your environment.');
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        // Validate Stripe-Signature header is present
        if (empty($sigHeader)) {
            Log::warning('Stripe webhook received without Stripe-Signature header', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json(['error' => 'Missing Stripe-Signature header'], 400);
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                $webhookSecret
            );
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (\Exception $e) {
            Log::error('Stripe webhook error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Webhook error'], 400);
        }

        // Idempotency check: prevent processing the same event twice
        $cacheKey = 'stripe_event_'.$event->id;
        if (Cache::has($cacheKey)) {
            Log::info('Stripe webhook event already processed', [
                'event_id' => $event->id,
                'event_type' => $event->type,
            ]);

            return response()->json(['success' => true, 'message' => 'Event already processed']);
        }

        // Mark event as processed (cache for 24 hours)
        Cache::put($cacheKey, true, now()->addHours(24));

        Log::info('Stripe webhook received', [
            'event_id' => $event->id,
            'event_type' => $event->type,
            'livemode' => $event->livemode,
        ]);

        // Route to appropriate handler based on event type
        try {
            match ($event->type) {
                'checkout.session.completed' => $this->handleCheckoutSessionCompleted($event),
                'payment_intent.payment_failed' => $this->handlePaymentFailed($event),
                'charge.refunded' => $this->handleChargeRefunded($event),
                'checkout.session.expired' => $this->handleCheckoutSessionExpired($event),
                'charge.dispute.created' => $this->handleDisputeCreated($event),
                default => $this->handleUnknownEvent($event),
            };

            Log::info('Stripe webhook processed successfully', [
                'event_id' => $event->id,
                'event_type' => $event->type,
            ]);
        } catch (\Exception $e) {
            Log::error('Stripe webhook handler failed', [
                'event_id' => $event->id,
                'event_type' => $event->type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Remove from cache so it can be retried
            Cache::forget($cacheKey);

            return response()->json(['error' => 'Handler failed'], 500);
        }

        return response()->json(['success' => true]);
    }

    private function handleCheckoutSessionCompleted(object $event): void
    {
        $session = $event->data->object;
        $orderId = $session->metadata->order_id ?? null;

        if (! $orderId) {
            Log::warning('Checkout session completed but missing order_id in metadata', [
                'session_id' => $session->id,
                'metadata' => $session->metadata,
            ]);

            return;
        }

        $order = Order::find($orderId);

        if (! $order) {
            Log::warning('Checkout session completed but order not found', [
                'order_id' => $orderId,
                'session_id' => $session->id,
            ]);

            return;
        }

        if ($order->status !== 'pending') {
            Log::info('Checkout session completed but order already processed', [
                'order_id' => $orderId,
                'order_status' => $order->status,
                'session_id' => $session->id,
            ]);

            return;
        }

        // Update order status
        $order->update([
            'status' => 'paid',
            'stripe_payment_intent' => $session->payment_intent,
            'paid_at' => now(),
        ]);

        Log::info('Order marked as paid', [
            'order_id' => $order->id,
            'payment_intent' => $session->payment_intent,
        ]);

        // Dispatch background job to handle tickets and send confirmation email
        ProcessStripeCheckoutSession::dispatch(
            $session->id,
            (int) $orderId,
            $session->payment_intent
        );
    }

    private function handlePaymentFailed(object $event): void
    {
        $paymentIntent = $event->data->object;
        $orderId = $paymentIntent->metadata->order_id ?? null;

        if (! $orderId) {
            Log::warning('Payment failed but no order_id in metadata', [
                'payment_intent_id' => $paymentIntent->id,
            ]);

            return;
        }

        $order = Order::find($orderId);

        if (! $order) {
            Log::warning('Payment failed but order not found', [
                'order_id' => $orderId,
                'payment_intent_id' => $paymentIntent->id,
            ]);

            return;
        }

        $order->update([
            'status' => 'failed',
            'stripe_payment_intent' => $paymentIntent->id,
        ]);

        Log::warning('Order marked as failed', [
            'order_id' => $order->id,
            'payment_intent_id' => $paymentIntent->id,
            'failure_code' => $paymentIntent->last_payment_error?->code ?? 'unknown',
            'failure_message' => $paymentIntent->last_payment_error?->message ?? 'No error message',
        ]);

        // TODO: Send payment failed notification email to customer
    }

    private function handleChargeRefunded(object $event): void
    {
        $charge = $event->data->object;
        $paymentIntentId = $charge->payment_intent;

        if (! $paymentIntentId) {
            Log::warning('Charge refunded but no payment intent', [
                'charge_id' => $charge->id,
            ]);

            return;
        }

        $order = Order::where('stripe_payment_intent', $paymentIntentId)->first();

        if (! $order) {
            Log::warning('Charge refunded but order not found', [
                'payment_intent_id' => $paymentIntentId,
                'charge_id' => $charge->id,
            ]);

            return;
        }

        $order->update([
            'status' => 'refunded',
        ]);

        Log::info('Order marked as refunded', [
            'order_id' => $order->id,
            'charge_id' => $charge->id,
            'amount_refunded' => $charge->amount_refunded,
        ]);

        // TODO: Send refund confirmation email to customer
        // TODO: Invalidate tickets associated with this order
    }

    private function handleCheckoutSessionExpired(object $event): void
    {
        $session = $event->data->object;
        $orderId = $session->metadata->order_id ?? null;

        if (! $orderId) {
            return;
        }

        $order = Order::find($orderId);

        if (! $order || $order->status !== 'pending') {
            return;
        }

        $order->update([
            'status' => 'expired',
        ]);

        Log::info('Order marked as expired', [
            'order_id' => $order->id,
            'session_id' => $session->id,
        ]);
    }

    private function handleDisputeCreated(object $event): void
    {
        $dispute = $event->data->object;
        $chargeId = $dispute->charge;

        Log::alert('Dispute created - immediate attention required', [
            'dispute_id' => $dispute->id,
            'charge_id' => $chargeId,
            'amount' => $dispute->amount,
            'reason' => $dispute->reason,
            'status' => $dispute->status,
        ]);

        // TODO: Notify admin team about dispute
        // TODO: Find order and mark it with dispute status
    }

    private function handleUnknownEvent(object $event): void
    {
        Log::info('Unhandled Stripe webhook event type', [
            'event_id' => $event->id,
            'event_type' => $event->type,
        ]);
    }
}
