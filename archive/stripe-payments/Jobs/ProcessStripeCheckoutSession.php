<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessStripeCheckoutSession implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $sessionId,
        public int $orderId,
        public string $paymentIntent
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $order = Order::with(['event', 'items.ticket', 'user'])->find($this->orderId);

            if (! $order) {
                Log::warning('ProcessStripeCheckoutSession: Order not found', [
                    'order_id' => $this->orderId,
                    'session_id' => $this->sessionId,
                ]);

                return;
            }

            DB::transaction(function () use ($order) {
                $ticketNumber = 1;

                // Process each order item
                foreach ($order->items as $orderItem) {
                    $ticket = $orderItem->ticket;

                    // If the order item has quantity > 1, we need to split it into individual tickets
                    if ($orderItem->quantity > 1) {
                        // Delete the original order item with quantity > 1
                        $orderItem->delete();

                        // Create individual order items with unique ticket codes
                        for ($i = 0; $i < $orderItem->quantity; $i++) {
                            OrderItem::create([
                                'order_id' => $order->id,
                                'ticket_id' => $ticket->id,
                                'quantity' => 1,
                                'price' => $ticket->price,
                                'ticket_code' => $this->generateTicketCode($order->id, $ticketNumber++),
                            ]);
                        }
                    } else {
                        // Just update the existing order item with a ticket code
                        $orderItem->update([
                            'ticket_code' => $this->generateTicketCode($order->id, $ticketNumber++),
                        ]);
                    }

                    // Update ticket sold count
                    $ticket->increment('quantity_sold', $orderItem->quantity);
                }
            });

            Log::info('ProcessStripeCheckoutSession: Successfully processed checkout session', [
                'order_id' => $this->orderId,
                'session_id' => $this->sessionId,
                'total_tickets' => $order->items()->sum('quantity'),
            ]);

            // Reload the order with fresh data including the new ticket codes
            $order->refresh();

            // Dispatch order confirmation email
            SendOrderConfirmationEmail::dispatch($order);
        } catch (\Exception $e) {
            Log::error('ProcessStripeCheckoutSession: Failed to process checkout session', [
                'order_id' => $this->orderId,
                'session_id' => $this->sessionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    private function generateTicketCode(int $orderId, int $itemNumber): string
    {
        return 'BIZSEED-'.str_pad($orderId, 6, '0', STR_PAD_LEFT).'-'.str_pad($itemNumber, 3, '0', STR_PAD_LEFT);
    }
}
