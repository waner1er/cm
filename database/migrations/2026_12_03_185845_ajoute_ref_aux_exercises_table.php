<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lots JSON (phase 3) : chaque exercice a une référence stable `{notion}-{nn}` et la date
 * de sa dernière synchronisation avec les fichiers. Plus de colonnes liées à une IA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('ref', 120)->nullable()->unique()->after('id');
            $table->timestamp('synchronise_le')->nullable()->after('source');
        });

        $compteurs = [];

        foreach (DB::table('exercises')->join('notions', 'notions.id', '=', 'exercises.notion_id')->orderBy('exercises.id')->get(['exercises.id', 'notions.slug']) as $exercice) {
            $compteurs[$exercice->slug] = ($compteurs[$exercice->slug] ?? 0) + 1;

            DB::table('exercises')->where('id', $exercice->id)->update([
                'ref' => $exercice->slug.'-'.str_pad((string) $compteurs[$exercice->slug], 2, '0', STR_PAD_LEFT),
            ]);
        }

        DB::table('exercises')->where('source', 'ia')->update(['source' => 'lot']);

        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['modele_ia', 'genere_le']);
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropUnique(['ref']);
            $table->dropColumn(['ref', 'synchronise_le']);
            $table->string('modele_ia')->nullable();
            $table->timestamp('genere_le')->nullable();
        });
    }
};
