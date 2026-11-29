<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages de l'établissement modifiables par l'admin, sous forme clé / valeur.
 * Première clé utilisée : « logo_chemin » (logo de l'école, RG29).
 * Ajouter un réglage plus tard ne demande pas de nouvelle migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametres', function (Blueprint $table) {
            $table->string('cle', 50)->primary();
            $table->text('valeur')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres');
    }
};
