<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->integer('sequence')->default(0);
            $table->string('address_no')->nullable();
            $table->uuid('sub_district_id')->nullable();
            $table->uuid('district_id')->nullable();
            $table->uuid('province_id')->nullable();
            $table->string('gmap_url')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_addresses');
    }
};
