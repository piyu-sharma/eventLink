<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('event_role_id')->nullable()->constrained('event_roles')->nullOnDelete();
            $table->foreignUuid('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('pending'); // pending, active, inactive
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);

            // Performance indexes
            $table->index('event_id', 'event_members_event_id_index');
            $table->index('user_id', 'event_members_user_id_index');
            $table->index('status', 'event_members_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_members');
    }
};
