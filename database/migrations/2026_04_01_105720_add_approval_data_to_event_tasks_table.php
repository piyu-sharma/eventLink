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
            $table->string('approval_complexity')->nullable()->after('actual_end_date');
            $table->integer('approval_requirements')->nullable()->after('approval_complexity');
            $table->integer('approval_work_quality')->nullable()->after('approval_requirements');
            $table->integer('approval_data_accuracy')->nullable()->after('approval_work_quality');
            $table->text('approval_comment')->nullable()->after('approval_data_accuracy');
            $table->foreignUuid('approved_by')->nullable()->after('approval_comment')->constrained('users')->nullOnDelete();
            $table->datetime('approved_at')->nullable()->after('approved_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn([
                'approval_complexity',
                'approval_requirements',
                'approval_work_quality',
                'approval_data_accuracy',
                'approval_comment',
                'approved_by',
                'approved_at',
            ]);
        });
    }
};
