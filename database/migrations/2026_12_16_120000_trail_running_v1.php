<?php

use App\Enums\Trail\TrailTechnicity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot trail running (V1), cf. docs/PRE-PLAN-trail-running.md du front.
 *
 * - Corrige le schéma : colonne `denivele` manquante dans les migrations,
 *   précision GPS (le schema dump avait decimal(8,2), soit ~1 km),
 *   distance en décimal (km).
 * - Remplace `difficulty` par `technicity` (1 roulant -> 4 très technique),
 *   avec reprise des données existantes.
 * - `time_to_complete` devient optionnel : la durée est estimée via le km-effort.
 * - Ajoute les champs "course" (flag + dates, pas de nouvelle entité) et "fastpack".
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('trails', 'denivele')) {
            Schema::table('trails', function (Blueprint $table) {
                $table->integer('denivele')->default(0);
            });
        }

        Schema::table('trails', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->change();
            $table->decimal('longitude', 11, 8)->change();
            $table->decimal('distance', 8, 2)->change();
            $table->integer('time_to_complete')->nullable()->change();

            $table->unsignedTinyInteger('technicity')->default(TrailTechnicity::PEU_TECHNIQUE->value);

            $table->boolean('is_race')->default(false);
            $table->dateTime('race_start_at')->nullable();
            $table->dateTime('race_end_at')->nullable();
            $table->string('race_url')->nullable();
            $table->json('race_cutoffs')->nullable();
            $table->json('race_aid_stations')->nullable();

            $table->boolean('is_fastpack')->default(false);
            $table->json('stages')->nullable();

            $table->index(['latitude', 'longitude']);
            $table->index(['is_race', 'race_start_at']);
        });

        if (Schema::hasColumn('trails', 'difficulty')) {
            foreach (['easy', 'moderate', 'medium', 'hard', 'expert', 'impossible'] as $difficulty) {
                DB::table('trails')
                    ->where('difficulty', $difficulty)
                    ->update(['technicity' => TrailTechnicity::fromLegacyDifficulty($difficulty)->value]);
            }

            Schema::table('trails', function (Blueprint $table) {
                $table->dropColumn('difficulty');
            });
        }
    }

    public function down(): void
    {
        Schema::table('trails', function (Blueprint $table) {
            $table->enum('difficulty', ['expert', 'hard', 'moderate', 'easy'])->default('moderate');
        });

        $legacy = [1 => 'easy', 2 => 'moderate', 3 => 'hard', 4 => 'expert'];
        foreach ($legacy as $technicity => $difficulty) {
            DB::table('trails')->where('technicity', $technicity)->update(['difficulty' => $difficulty]);
        }

        Schema::table('trails', function (Blueprint $table) {
            $table->dropIndex(['latitude', 'longitude']);
            $table->dropIndex(['is_race', 'race_start_at']);
            $table->dropColumn([
                'technicity',
                'is_race',
                'race_start_at',
                'race_end_at',
                'race_url',
                'race_cutoffs',
                'race_aid_stations',
                'is_fastpack',
                'stages',
            ]);
        });
    }
};
