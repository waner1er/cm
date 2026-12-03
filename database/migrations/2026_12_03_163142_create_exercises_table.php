<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notion_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->unsignedTinyInteger('difficulte')->default(1);
            $table->json('payload');
            $table->json('solution');
            $table->text('explication')->nullable();
            $table->text('indice')->nullable();
            $table->string('statut', 20)->default('brouillon');
            $table->string('motif_rejet')->nullable();
            $table->string('source', 20)->default('manuel');
            $table->string('modele_ia')->nullable();
            $table->timestamp('genere_le')->nullable();
            $table->timestamps();

            $table->index(['notion_id', 'statut', 'difficulte']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
