<?php

use Database\Seeders\GelSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogue de gels de référence pour le calculateur de glucides (données dans GelSeeder).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gels', function (Blueprint $table) {
            $table->id();
            $table->string('brand');
            $table->string('name');
            $table->decimal('carbs_g', 5, 1);
            $table->unsignedSmallInteger('sodium_mg')->nullable();
            $table->unsignedSmallInteger('caffeine_mg')->default(0);
            $table->unsignedSmallInteger('weight_g')->nullable();
            $table->unsignedSmallInteger('volume_ml')->nullable();
            $table->string('source_url')->nullable();
            $table->date('checked_at')->nullable();
            $table->timestamps();

            $table->unique(['brand', 'name']);
        });

        // The rows live in a seeder: a schema dump (used by the tests) keeps no data.
        (new GelSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('gels');
    }
};
