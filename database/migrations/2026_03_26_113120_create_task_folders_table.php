<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('task_folders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_task_id')->constrained('event_tasks')->cascadeOnDelete();
            $table->string('name');
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_folders');
    }
};
