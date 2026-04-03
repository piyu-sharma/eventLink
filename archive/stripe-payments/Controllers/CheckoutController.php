<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateCheckoutSessionRequest;
use App\Models\Order;
use App\Models\OrganizerQuestionResponse;
use App\Models\Promotion;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class CheckoutController extends Controller
{
    public function createSession(CreateCheckoutSessionRequest $request): JsonResponse
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        $validated = $request->validated();

        // Load all tickets once to avoid N+1 queries
        $ticketIds = collect($validated['items'])->pluck('ticket_id');
        $ticketsById = Ticket::with('event')->whereIn('id', $ticketIds)->get()->keyBy('id');

        // Calculate totals across all items
        $subtotal = 0;
        $totalDiscount = 0;
        $lineItems = [];
        $tickets = [];
        $eventId = null;
        $bestPromotion = null;
        $bestDiscountAmount = 0;

        foreach ($validated['items'] as $item) {
            $ticket = $ticketsById[$item['ticket_id']] ?? null;
            if (! $ticket) {
                return response()->json([
                    'message' => 'Ticket not found.',
                    'errors' => ['ticket' => 'One or more tickets could not be found.'],
                ], 422);
            }

            // Double-check ticket availability and user limits
            if (! $ticket->canUserPurchase(auth()->id(), $item['quantity'])) {
                return response()->json([
                    'message' => 'Ticket purchase validation failed.',
                    'errors' => ['ticket' => 'One or more tickets are no longer available or you have reached the purchase limit.'],
                ], 422);
            }

            $tickets[] = ['ticket' => $ticket, 'quantity' => $item['quantity']];
            $subtotal += $ticket->price * $item['quantity'];

            // Set event_id from first ticket (all tickets should be from same event)
            if ($eventId === null) {
                $eventId = $ticket->event_id;
            }

            // Find applicable promotions for this ticket
            $ticketPromotions = Promotion::where(function ($query) use ($ticket) {
                $query->where('ticket_id', $ticket->id)
                    ->orWhere(function ($q) use ($ticket) {
                        $q->where('event_id', $ticket->event_id)
                            ->whereNull('ticket_id');
                    });
            })
                ->where('active', true)
                ->get();

            // Find the best promotion for this ticket
            foreach ($ticketPromotions as $promotion) {
                $discount = $promotion->calculateDiscount($ticket->price, $item['quantity']);
                if ($discount > $bestDiscountAmount) {
                    $bestDiscountAmount = $discount;
                    $bestPromotion = $promotion;
                }
            }
        }

        $totalDiscount = $bestDiscountAmount;
        $total = $subtotal - $totalDiscount;

        // Build line items for Stripe using already-loaded tickets
        foreach ($validated['items'] as $item) {
            $ticket = $ticketsById[$item['ticket_id']];

            $lineItems[] = [
                'price_data' => [
                    'currency' => 'thb',
                    'product_data' => [
                        'name' => $ticket->name,
                        'description' => $ticket->event->name,
                    ],
                    'unit_amount' => (int) ($ticket->price * 100),
                ],
                'quantity' => $item['quantity'],
            ];
        }

        $order = Order::create([
            'order_number' => 'ORD-'.strtoupper(Str::random(10)),
            'user_id' => auth()->id(),
            'event_id' => $eventId,
            'promotion_id' => $bestPromotion?->id,
            'subtotal' => $subtotal,
            'discount' => $totalDiscount,
            'tax' => 0,
            'total' => $total,
            'currency' => 'THB',
            'status' => 'pending',
        ]);

        // Create order items for traceability
        foreach ($tickets as $ticketData) {
            $order->items()->create([
                'ticket_id' => $ticketData['ticket']->id,
                'quantity' => $ticketData['quantity'],
                'price' => $ticketData['ticket']->price,
            ]);
        }

        // Store organizer question responses
        if (! empty($validated['organizer_responses'])) {
            foreach ($validated['organizer_responses'] as $questionId => $responseValue) {
                OrganizerQuestionResponse::create([
                    'organizer_question_id' => $questionId,
                    'order_id' => $order->id,
                    'response_value' => is_array($responseValue) ? json_encode($responseValue) : $responseValue,
                ]);
            }
        }

        $session = Session::create([
            'payment_method_types' => ['card', 'promptpay'],
            'line_items' => $lineItems,
            'mode' => 'payment',
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
            'metadata' => [
                'order_id' => $order->id,
            ],
        ]);

        $order->update(['stripe_session_id' => $session->id]);

        return response()->json(['url' => $session->url]);
    }

    public function success(): Response
    {
        $sessionId = request()->query('session_id');

        $order = null;
        if ($sessionId) {
            $order = Order::with(['event', 'items.ticket'])
                ->where('stripe_session_id', $sessionId)
                ->where('user_id', auth()->id())
                ->first();
        }

        $user = auth()->user();

        return Inertia::render('events/success', [
            'order' => $order,
            'userData' => array_merge(
                $user->only([
                    'full_name',
                    'display_name',
                    'job_title',
                    'organization',
                    'based_location',
                    'avatarPath',
                ]),
                [
                    'events_count' => $user->events_count,
                    'connections_count' => $user->connections_count,
                ]
            ),
        ]);
    }

    public function cancel(): RedirectResponse
    {
        return redirect()->route('events.bizseed.ticket')
            ->with('error', 'Payment cancelled. Please try again.');
    }
}
