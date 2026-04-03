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
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->foreignUuid('team_id')->nullable()->after('owner_id')->constrained('teams')->nullOnDelete();
            $table->index('team_id', 'event_tasks_team_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropIndex('event_tasks_team_id_index');
            $table->dropColumn('team_id');
        });
    }
};
