<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_drive_contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_drive_id')->constrained('event_drives')->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->string('file_name');
            $table->float('file_size')->nullable();
            $table->string('file_type');
            $table->string('url')->nullable();
            $table->string('content_type')->default('file'); // file, folder
            $table->string('external_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // Add self-referential foreign key after table creation (PostgreSQL requirement)
        Schema::table('event_drive_contents', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('event_drive_contents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_drive_contents');
    }
};
