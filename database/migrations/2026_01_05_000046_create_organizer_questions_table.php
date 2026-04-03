<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizer_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('question_text_en');
            $table->string('question_text_th')->nullable();
            $table->string('field_type'); // text, textarea, radio, checkbox, select, rating, button_group
            $table->json('field_options')->nullable();
            $table->json('validation_rules')->nullable();
            $table->integer('sequence')->default(0);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizer_questions');
    }
};
