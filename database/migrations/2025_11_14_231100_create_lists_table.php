<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The `lists` table was created by a migration that no longer exists: it only
 * survived in database/schema/mysql-schema.sql. This restores it so that the
 * migration history alone can rebuild the schema. The timestamp places it
 * before `create_list_trail_table`, which references it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Databases built from the schema dump already have it.
        if (Schema::hasTable('lists')) {
            return;
        }

        Schema::create('lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Intentionally empty: on existing databases this migration did not create
     * the table, so rolling it back must not drop it (trail_lists depends on it).
     */
    public function down(): void
    {
        //
    }
};
