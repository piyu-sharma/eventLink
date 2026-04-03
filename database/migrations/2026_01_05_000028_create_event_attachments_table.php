<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('attachable_id'); // Polymorphic - can be event, task, etc.
            $table->string('attachable_type')->nullable();
            $table->string('file_name');
            $table->float('file_size');
            $table->string('file_type');
            $table->string('url');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_attachments');
    }
};
