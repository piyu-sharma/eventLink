<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_task_announcement_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('announcement_id')->constrained('event_task_announcements')->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->text('content');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Add self-referential foreign key after table creation (PostgreSQL requirement)
        Schema::table('event_task_announcement_comments', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('event_task_announcement_comments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_task_announcement_comments');
    }
};
