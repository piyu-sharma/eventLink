<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_core_team')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('remark')->nullable();
            $table->timestamps();

            // Performance indexes
            $table->index('organization_id', 'teams_organization_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
