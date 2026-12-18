<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trail page data: the start location (reverse geocoding) and the GPX stats
 * that were not stored yet. All nullable: existing trails are filled by
 * `trails:geocode` and `trails:refresh-stats`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trails', function (Blueprint $table) {
            $table->string('city')->nullable()->after('longitude');
            $table->string('department')->nullable()->after('city');
            $table->unsignedInteger('denivele_negatif')->nullable()->after('denivele');
            $table->smallInteger('altitude_min')->nullable()->after('denivele_negatif');
            $table->smallInteger('altitude_max')->nullable()->after('altitude_min');
            $table->boolean('is_loop')->nullable()->after('altitude_max');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trails', function (Blueprint $table) {
            $table->dropColumn(['city', 'department', 'denivele_negatif', 'altitude_min', 'altitude_max', 'is_loop']);
        });
    }
};
