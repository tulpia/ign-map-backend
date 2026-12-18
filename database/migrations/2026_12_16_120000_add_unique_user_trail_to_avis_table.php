<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One review per user and trail. Existing duplicates are not deleted here:
 * the migration stops and lists them so they can be resolved by hand.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $duplicates = DB::table('avis')
            ->select('user_id', 'trail_id')
            ->groupBy('user_id', 'trail_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Duplicate reviews (user_id/trail_id) must be removed first: '
                .$duplicates->map(fn ($row) => "{$row->user_id}/{$row->trail_id}")->implode(', ')
            );
        }

        Schema::table('avis', function (Blueprint $table) {
            $table->unique(['user_id', 'trail_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avis', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'trail_id']);
        });
    }
};
