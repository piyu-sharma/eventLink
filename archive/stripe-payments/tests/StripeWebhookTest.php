<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Helper function to generate a valid Stripe webhook signature
 *
 * @param  string  $payload  The JSON payload
 * @param  string  $secret  The webhook secret
 * @param  int|null  $timestamp  Optional timestamp (defaults to current time)
 * @return string The Stripe-Signature header value
 */
function generateStripeSignature(string $payload, string $secret, ?int $timestamp = null): string
{
    $timestamp = $timestamp ?? time();
    $signedPayload = "{$timestamp}.{$payload}";
    $signature = hash_hmac('sha256', $signedPayload, $secret);

    return "t={$timestamp},v1={$signature}";
}

/**
 * Helper function to create a minimal checkout.session.completed event payload
 */
function createCheckoutSessionPayload(string $eventId = 'evt_test_123', ?int $orderId = null): string
{
    return json_encode([
        'id' => $eventId,
        'object' => 'event',
        'type' => 'checkout.session.completed',
        'livemode' => false,
        'data' => [
            'object' => [
                'id' => 'cs_test_123',
                'object' => 'checkout.session',
                'payment_intent' => 'pi_test_123',
                'payment_status' => 'paid',
                'status' => 'complete',
                'metadata' => [
                    'order_id' => $orderId,
                ],
            ],
        ],
    ]);
}

// Disable all middleware for webhook tests to avoid middleware resolution issues in testing
beforeEach(function () {
    $this->withoutMiddleware();
});

/*
|--------------------------------------------------------------------------
| Signature Verification Tests
|--------------------------------------------------------------------------
*/

test('webhook rejects requests without Stripe-Signature header', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    $payload = createCheckoutSessionPayload();

    $response = $this->postJson(route('stripe.webhook'), json_decode($payload, true));

    $response->assertStatus(400)
        ->assertJson(['error' => 'Missing Stripe-Signature header']);
});

test('webhook rejects requests with invalid signature', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    $payload = createCheckoutSessionPayload();

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => 't=1234567890,v1=invalid_signature', 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Invalid signature']);
});

test('webhook rejects requests with tampered payload', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);

    // Generate signature for original payload
    $originalPayload = createCheckoutSessionPayload();
    $signature = generateStripeSignature($originalPayload, $secret);

    // Send a different (tampered) payload
    $tamperedPayload = createCheckoutSessionPayload('evt_tampered_456');

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $tamperedPayload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Invalid signature']);
});

test('webhook rejects requests with expired timestamp', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);

    $payload = createCheckoutSessionPayload();
    // Stripe rejects signatures older than 5 minutes (300 seconds)
    $expiredTimestamp = time() - 400;
    $signature = generateStripeSignature($payload, $secret, $expiredTimestamp);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Invalid signature']);
});

test('webhook accepts requests with valid signature', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = createCheckoutSessionPayload('evt_valid_'.uniqid());
    $signature = generateStripeSignature($payload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    // Should succeed (200) - the handler may log warning about missing order but signature is valid
    $response->assertStatus(200);
});

test('webhook rejects requests with wrong secret', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_correct_secret');

    $payload = createCheckoutSessionPayload();
    // Generate signature with a different secret
    $signature = generateStripeSignature($payload, 'whsec_wrong_secret');

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Invalid signature']);
});

/*
|--------------------------------------------------------------------------
| Configuration Validation Tests
|--------------------------------------------------------------------------
*/

test('webhook throws exception when webhook secret is not configured', function () {
    Config::set('services.stripe.webhook_secret', null);

    $payload = createCheckoutSessionPayload();
    $signature = 't=1234567890,v1=fake_signature';

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(500);
});

test('webhook throws exception when webhook secret is empty string', function () {
    Config::set('services.stripe.webhook_secret', '');

    $payload = createCheckoutSessionPayload();
    $signature = 't=1234567890,v1=fake_signature';

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(500);
});

/*
|--------------------------------------------------------------------------
| Logging Tests
|--------------------------------------------------------------------------
*/

test('webhook logs warning for missing signature header', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(function ($message, $context) {
            return $message === 'Stripe webhook received without Stripe-Signature header'
                && isset($context['ip'])
                && isset($context['user_agent']);
        });

    $payload = createCheckoutSessionPayload();

    $this->postJson(route('stripe.webhook'), json_decode($payload, true));
});

test('webhook logs warning for invalid signature', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(function ($message, $context) {
            return $message === 'Stripe webhook signature verification failed'
                && isset($context['error'])
                && isset($context['ip']);
        });

    $payload = createCheckoutSessionPayload();

    $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => 't=1234567890,v1=invalid', 'CONTENT_TYPE' => 'application/json'],
        $payload
    );
});

test('webhook logs critical error when webhook secret is not configured', function () {
    Config::set('services.stripe.webhook_secret', null);

    Log::shouldReceive('critical')
        ->once()
        ->withArgs(function ($message, $context) {
            return $message === 'Stripe webhook secret is not configured'
                && isset($context['ip']);
        });

    // Also need to allow for error logging when exception is thrown
    Log::shouldReceive('error')->andReturnNull();

    $payload = createCheckoutSessionPayload();

    $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => 't=1234567890,v1=fake', 'CONTENT_TYPE' => 'application/json'],
        $payload
    );
});

/*
|--------------------------------------------------------------------------
| Malformed Payload Tests
|--------------------------------------------------------------------------
*/

test('webhook rejects malformed JSON payload', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);

    $malformedPayload = '{"invalid json';
    $signature = generateStripeSignature($malformedPayload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $malformedPayload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Webhook error']);
});

test('webhook rejects empty payload', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);

    $emptyPayload = '';
    $signature = generateStripeSignature($emptyPayload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $emptyPayload
    );

    $response->assertStatus(400);
});

/*
|--------------------------------------------------------------------------
| Idempotency Tests
|--------------------------------------------------------------------------
*/

test('webhook returns success for duplicate event', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $eventId = 'evt_duplicate_'.uniqid();
    $payload = createCheckoutSessionPayload($eventId);
    $signature = generateStripeSignature($payload, $secret);

    // First request
    $response1 = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );
    $response1->assertStatus(200);

    // Second request with same event ID (same signature since same payload)
    $response2 = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response2->assertStatus(200)
        ->assertJson(['success' => true, 'message' => 'Event already processed']);
});

/*
|--------------------------------------------------------------------------
| Signature Header Format Tests
|--------------------------------------------------------------------------
*/

test('webhook rejects malformed signature header - missing timestamp', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    $payload = createCheckoutSessionPayload();

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => 'v1=somesignature', 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Invalid signature']);
});

test('webhook rejects malformed signature header - missing v1 signature', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    $payload = createCheckoutSessionPayload();

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => 't=1234567890', 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Invalid signature']);
});

test('webhook rejects empty signature header', function () {
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret');

    $payload = createCheckoutSessionPayload();

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => '', 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(400)
        ->assertJson(['error' => 'Missing Stripe-Signature header']);
});

/*
|--------------------------------------------------------------------------
| Event Type Handling Tests
|--------------------------------------------------------------------------
*/

test('webhook handles checkout.session.completed event', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = createCheckoutSessionPayload('evt_checkout_'.uniqid());
    $signature = generateStripeSignature($payload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(200)
        ->assertJson(['success' => true]);
});

test('webhook handles unknown event type gracefully', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = json_encode([
        'id' => 'evt_unknown_'.uniqid(),
        'object' => 'event',
        'type' => 'unknown.event.type',
        'livemode' => false,
        'data' => [
            'object' => [],
        ],
    ]);
    $signature = generateStripeSignature($payload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(200)
        ->assertJson(['success' => true]);
});

test('webhook handles payment_intent.payment_failed event', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = json_encode([
        'id' => 'evt_payment_failed_'.uniqid(),
        'object' => 'event',
        'type' => 'payment_intent.payment_failed',
        'livemode' => false,
        'data' => [
            'object' => [
                'id' => 'pi_failed_123',
                'object' => 'payment_intent',
                'metadata' => [],
                'last_payment_error' => [
                    'code' => 'card_declined',
                    'message' => 'Your card was declined.',
                ],
            ],
        ],
    ]);
    $signature = generateStripeSignature($payload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(200)
        ->assertJson(['success' => true]);
});

test('webhook handles charge.refunded event', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = json_encode([
        'id' => 'evt_refund_'.uniqid(),
        'object' => 'event',
        'type' => 'charge.refunded',
        'livemode' => false,
        'data' => [
            'object' => [
                'id' => 'ch_refunded_123',
                'object' => 'charge',
                'payment_intent' => 'pi_nonexistent',
                'amount_refunded' => 1000,
            ],
        ],
    ]);
    $signature = generateStripeSignature($payload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(200)
        ->assertJson(['success' => true]);
});

test('webhook handles charge.dispute.created event and logs alert', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = json_encode([
        'id' => 'evt_dispute_'.uniqid(),
        'object' => 'event',
        'type' => 'charge.dispute.created',
        'livemode' => false,
        'data' => [
            'object' => [
                'id' => 'dp_123',
                'object' => 'dispute',
                'charge' => 'ch_123',
                'amount' => 1000,
                'reason' => 'fraudulent',
                'status' => 'needs_response',
            ],
        ],
    ]);
    $signature = generateStripeSignature($payload, $secret);

    // Allow all log methods
    Log::shouldReceive('info')->andReturnNull();
    Log::shouldReceive('alert')
        ->once()
        ->withArgs(function ($message, $context) {
            return $message === 'Dispute created - immediate attention required'
                && $context['dispute_id'] === 'dp_123'
                && $context['reason'] === 'fraudulent';
        });

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(200);
});

test('webhook handles checkout.session.expired event', function () {
    $secret = 'whsec_test_secret';
    Config::set('services.stripe.webhook_secret', $secret);
    Config::set('services.stripe.secret', 'sk_test_key');

    $payload = json_encode([
        'id' => 'evt_expired_'.uniqid(),
        'object' => 'event',
        'type' => 'checkout.session.expired',
        'livemode' => false,
        'data' => [
            'object' => [
                'id' => 'cs_expired_123',
                'object' => 'checkout.session',
                'metadata' => [],
            ],
        ],
    ]);
    $signature = generateStripeSignature($payload, $secret);

    $response = $this->call(
        'POST',
        route('stripe.webhook'),
        [],
        [],
        [],
        ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'],
        $payload
    );

    $response->assertStatus(200)
        ->assertJson(['success' => true]);
});
