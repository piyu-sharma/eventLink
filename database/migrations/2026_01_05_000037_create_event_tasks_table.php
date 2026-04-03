<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->foreignUuid('task_category_id')->nullable()->constrained('task_categories')->nullOnDelete();
            $table->foreignUuid('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('waiting'); // waiting, doing, revise, approved, done, cancelled
            $table->string('priority')->default('medium'); // low, medium, high, urgent
            $table->datetime('plan_start_date')->nullable();
            $table->datetime('plan_end_date')->nullable();
            $table->datetime('actual_start_date')->nullable();
            $table->datetime('actual_end_date')->nullable();
            $table->integer('sequence')->default(0);
            $table->timestamps();

            // Performance indexes
            $table->index('event_id', 'event_tasks_event_id_index');
            $table->index('owner_id', 'event_tasks_owner_id_index');
            $table->index('status', 'event_tasks_status_index');
            $table->index('priority', 'event_tasks_priority_index');
        });

        // Add self-referential foreign key after table creation (PostgreSQL requirement)
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('event_tasks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_tasks');
    }
};
