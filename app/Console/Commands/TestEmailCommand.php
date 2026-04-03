<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderConfirmationMail;

class TestEmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:email {email=ben.b.boisclair@gmail.com}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test email sending with Resend';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');
        
        $this->info("Creating test order data...");
        
        // Create test user
        $user = new User();
        $user->id = 1;
        $user->name = 'Test User';
        $user->email = $email;
        
        // Create test event
        $event = new Event();
        $event->id = 1;
        $event->name = 'Bizseed Entrepreneurship Summit 2024';
        $event->start_date = now()->addDays(14)->setTime(9, 0);
        $event->end_date = now()->addDays(14)->setTime(17, 0);
        $event->venue = 'Bangkok Convention Center';
        
        // Create test ticket
        $ticket = new Ticket();
        $ticket->id = 1;
        $ticket->name = 'Early Bird Ticket';
        $ticket->price = 2500;
        
        // Create test order
        $order = new Order();
        $order->id = 123;
        $order->order_number = 'TEST-2024-123';
        $order->total = 5000;
        $order->currency = 'THB';
        $order->paid_at = now();
        $order->setRelation('user', $user);
        $order->setRelation('event', $event);
        
        // Create test order items
        $items = collect([
            (object) [
                'id' => 1,
                'ticket_code' => 'BIZSEED-000123-001',
                'price' => 2500,
                'ticket' => $ticket,
            ],
            (object) [
                'id' => 2,
                'ticket_code' => 'BIZSEED-000123-002',
                'price' => 2500,
                'ticket' => $ticket,
            ],
        ]);
        
        $order->setRelation('items', $items);
        
        $this->info("Sending test email to: {$email}");
        
        try {
            Mail::to($email)->send(new OrderConfirmationMail($order));
            $this->info("✅ Email sent successfully!");
            $this->info("Check your inbox at: {$email}");
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Failed to send email: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            
            return Command::FAILURE;
        }
    }
}