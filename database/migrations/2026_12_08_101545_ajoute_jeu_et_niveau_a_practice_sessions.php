<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une partie de jeu (mode `jeu`) retient le jeu du catalogue (`App\Jeux\Catalogue`) et le niveau joué :
 * les étoiles, les records et l'ouverture des niveaux se calculent à partir de ces parties.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->string('jeu', 60)->nullable()->after('mode');
            $table->unsignedTinyInteger('niveau')->nullable()->after('jeu');
            $table->index(['child_id', 'jeu']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->dropIndex(['child_id', 'jeu']);
            $table->dropColumn(['jeu', 'niveau']);
        });
    }
};
