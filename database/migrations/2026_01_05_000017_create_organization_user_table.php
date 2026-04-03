<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role')->default('member'); // owner, co_owner, admin, member
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);

            // Performance indexes
            $table->index('role', 'organization_user_role_index');
            $table->index('last_accessed_at', 'organization_user_last_accessed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_user');
    }
};
