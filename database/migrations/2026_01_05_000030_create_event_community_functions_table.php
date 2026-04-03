<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_community_functions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_community_id')->constrained('event_communities')->cascadeOnDelete();
            $table->foreignUuid('community_function_id')->constrained('community_functions')->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['event_community_id', 'community_function_id'], 'ecf_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_community_functions');
    }
};
