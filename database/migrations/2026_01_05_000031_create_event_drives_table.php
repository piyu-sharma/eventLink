<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_drives', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->uuid('event_key_id')->nullable();
            $table->string('name');
            $table->string('bucket_name')->nullable();
            $table->text('description')->nullable();
            $table->string('drive_type')->nullable(); // google_drive, onedrive, dropbox, local
            $table->string('external_id')->nullable();
            $table->string('external_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_drives');
    }
};
