<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignUuid('stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('attendees')->default(0);
            $table->integer('exhibitors')->default(0);
            $table->datetime('start_date');
            $table->datetime('end_date');
            $table->string('venue')->nullable();
            $table->string('part_not_change')->nullable();
            $table->string('status')->default('draft');
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            // Performance indexes
            $table->index('organization_id', 'events_organization_id_index');
            $table->index('status', 'events_status_index');
            $table->index('is_public', 'events_is_public_index');
            $table->index(['organization_id', 'start_date'], 'events_org_start_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
