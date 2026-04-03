<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->integer('quantity')->nullable();
            $table->integer('max_per_user')->nullable();
            $table->integer('quantity_sold')->default(0);
            $table->boolean('is_active')->default(true);
            $table->datetime('sales_start_at')->nullable();
            $table->datetime('sales_end_at')->nullable();
            $table->timestamps();

            // Performance indexes
            $table->index('event_id', 'tickets_event_id_index');
            $table->index('is_active', 'tickets_is_active_index');
            $table->index(['event_id', 'is_active'], 'tickets_event_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
