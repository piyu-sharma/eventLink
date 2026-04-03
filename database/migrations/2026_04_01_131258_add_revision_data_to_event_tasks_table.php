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
            $table->text('revision_comment')->nullable()->after('approved_at');
            $table->datetime('revision_due_date')->nullable()->after('revision_comment');
            $table->foreignUuid('revision_requested_by')->nullable()->after('revision_due_date')->constrained('users')->nullOnDelete();
            $table->datetime('revision_requested_at')->nullable()->after('revision_requested_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->dropForeign(['revision_requested_by']);
            $table->dropColumn([
                'revision_comment',
                'revision_due_date',
                'revision_requested_by',
                'revision_requested_at',
            ]);
        });
    }
};
