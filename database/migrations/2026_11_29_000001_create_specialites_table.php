<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spécialités d'une filière, choisies à partir d'une certaine année d'étude
 * (RG27). Exemple : en IG3, « Administration des Réseaux Informatiques » (ARI)
 * et « Analyse et Programmation Informatique » (API).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filiere_id')->constrained('filieres')->restrictOnDelete();
            $table->string('code', 20);                      // ex. « ARI »
            $table->string('libelle', 150);                  // ex. « Administration des Réseaux Informatiques »
            $table->unsignedTinyInteger('niveau')->default(3); // année d'étude où elle commence
            $table->timestamps();

            $table->unique(['filiere_id', 'code']);          // code unique dans la filière
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialites');
    }
};
