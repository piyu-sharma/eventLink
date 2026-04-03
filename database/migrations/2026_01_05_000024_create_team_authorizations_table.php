<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_authorizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignUuid('authorization_id')->constrained('organization_authorizations')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->enum('permission_level', ['view', 'edit'])->default('view');
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'authorization_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_authorizations');
    }
};
