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
        Schema::table('events', function (Blueprint $table) {
            $table->string('language', 10)->nullable()->after('description');
            $table->json('involvement_types')->nullable()->after('language');
            $table->string('venue_type')->nullable()->after('venue');
            $table->integer('capacity')->nullable()->after('venue_type');
            $table->string('location_details', 500)->nullable()->after('capacity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['language', 'involvement_types', 'venue_type', 'capacity', 'location_details']);
        });
    }
};
