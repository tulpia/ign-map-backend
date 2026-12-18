<?php

use App\Enums\Trail\TrailTechnicity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot trail running (V1), cf. docs/PRE-PLAN-trail-running.md du front.
 *
 * La précision GPS, la distance en décimal, la colonne `denivele` et l'index
 * (latitude, longitude) sont déjà traités par les migrations 2026_12_16_100000
 * et 2026_12_16_110000.
 * - Remplace `difficulty` par `technicity` (1 roulant -> 4 très technique),
 *   avec reprise des données existantes.
 * - `time_to_complete` devient optionnel : la durée est estimée via le km-effort.
 * - Ajoute les champs "course" (flag + dates, pas de nouvelle entité) et "fastpack".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trails', function (Blueprint $table) {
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
