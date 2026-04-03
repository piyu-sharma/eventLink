<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('email')->nullable();
            $table->timestamp('invite_expire_date')->nullable();
            $table->string('role')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'user_id']);

            // Composite index for active team member queries
            $table->index(['team_id', 'is_active'], 'team_user_team_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_user');
    }
};
