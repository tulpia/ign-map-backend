<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The live schema stored coordinates as decimal(8,2) (about 1 km of precision)
 * and the distance in km as an integer. Both come from the GPX file, so run
 * `php artisan trails:refresh-stats` afterwards to recompute the values that
 * were already truncated.
 *
 * It also aligns a database built from migrations only (no schema dump) with
 * the real schema: the `denivele` column and the current difficulty values.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('trails', 'denivele')) {
            Schema::table('trails', function (Blueprint $table) {
                $table->integer('denivele')->default(0);
            });
        }

        Schema::table('trails', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->change();
            $table->decimal('longitude', 10, 7)->change();
            $table->decimal('distance', 8, 2)->change();
            $table->enum('difficulty', ['expert', 'hard', 'moderate', 'easy'])->default('moderate')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Lossy: coordinates go back to 2 decimals and distance to whole km.
     */
    public function down(): void
    {
        Schema::table('trails', function (Blueprint $table) {
            $table->decimal('latitude', 8, 2)->change();
            $table->decimal('longitude', 8, 2)->change();
            $table->integer('distance')->change();
        });
    }
};
