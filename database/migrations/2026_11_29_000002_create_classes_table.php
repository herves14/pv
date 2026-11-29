<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Classes (groupes) : la salle de cours réelle à laquelle un PV se rapporte (RG28).
 *
 *   filière + année d'étude (niveau) + spécialité (facultative) + groupe (facultatif)
 *   IG      + 1                      +                          + A        -> « IG1/A »
 *   IG      + 3                      + ARI                      +          -> « IG3-ARI »
 *   IG      + 3                      + API                      + B        -> « IG3-API/B »
 *
 * Le libellé est calculé par le modèle Classe et stocké : il sert à
 * l'affichage, à la recherche et garantit l'unicité (pas deux « IG1/A »).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->unsignedTinyInteger('niveau');                 // 1, 2, 3…
            $table->foreignId('specialite_id')->nullable()->constrained('specialites')->restrictOnDelete();
            $table->string('groupe', 10)->nullable();             // « A », « C »…
            $table->string('libelle', 60)->unique();              // « IG3-ARI/A »
            $table->timestamps();

            $table->index(['filiere_id', 'niveau']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
