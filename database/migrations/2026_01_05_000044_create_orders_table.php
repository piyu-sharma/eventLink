<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_number')->unique();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('currency', 3)->default('THB');
            $table->string('status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('stripe_session_id')->nullable();
            $table->string('stripe_payment_intent')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // Performance indexes
            $table->index('user_id', 'orders_user_id_index');
            $table->index('event_id', 'orders_event_id_index');
            $table->index('status', 'orders_status_index');
            $table->index('stripe_session_id', 'orders_stripe_session_id_index');
            $table->index('paid_at', 'orders_paid_at_index');
            $table->index('stripe_payment_intent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
