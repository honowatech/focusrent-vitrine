<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Recherches faites sur le site public (palette et page de résultats) : la requête,
     * son nombre de résultats et le résultat choisi. Aucune adresse IP.
     */
    public function up(): void
    {
        Schema::create('search_queries', function (Blueprint $table) {
            $table->id();
            $table->string('query', 80);
            // Requête repliée (sans accents ni majuscules) : regroupe « Loyer » et « loyer ».
            $table->string('normalized', 80)->index();
            $table->string('locale', 8)->index();
            $table->string('source', 16)->index();
            // Jeton d'une recherche de la page de résultats : le clic complète la même ligne.
            $table->string('token', 32)->nullable()->index();
            $table->unsignedSmallInteger('results_count');
            $table->string('clicked_id', 191)->nullable();
            $table->string('clicked_type', 16)->nullable();
            $table->unsignedTinyInteger('clicked_position')->nullable();
            // Même identifiant anonyme que les visites (empreinte de la session).
            $table->string('visitor_id', 64)->nullable()->index();
            $table->boolean('is_bot')->default(false)->index();
            $table->timestamp('searched_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_queries');
    }
};
