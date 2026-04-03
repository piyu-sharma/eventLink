<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_executors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('team_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Unique constraint: same user can't be added twice for same team in same org
            $table->unique(['organization_id', 'team_id', 'user_id']);
        });

        // Add approver column to organizations table
        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignUuid('current_approver_id')->nullable()->after('owner_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign(['current_approver_id']);
            $table->dropColumn('current_approver_id');
        });

        Schema::dropIfExists('organization_executors');
    }
};
