<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un PV peut maintenant être rattaché à une classe (IG1/A, IG3-ARI…) (RG28).
 *
 * La colonne est facultative : un PV qui concerne toute la promotion n'a pas
 * de classe, et les PV déjà archivés restent valables.
 *
 * L'unicité (RG13) inclut désormais la classe : IG1/A et IG1/C peuvent avoir
 * chacune leur PV pour le même semestre. Ordre important pour MySQL : on crée
 * le nouvel index AVANT de supprimer l'ancien, car la clé étrangère
 * promotion_id a toujours besoin d'un index qui commence par cette colonne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proces_verbaux', function (Blueprint $table) {
            $table->foreignId('classe_id')->nullable()->after('semestre_id')
                ->constrained('classes')->restrictOnDelete();
        });

        Schema::table('proces_verbaux', function (Blueprint $table) {
            $table->unique(
                ['promotion_id', 'annee_academique_id', 'semestre_id', 'session', 'classe_id'],
                'pv_unique_combinaison_classe'
            );
        });

        Schema::table('proces_verbaux', function (Blueprint $table) {
            $table->dropUnique('pv_unique_combinaison');
        });
    }

    public function down(): void
    {
        Schema::table('proces_verbaux', function (Blueprint $table) {
            $table->unique(['promotion_id', 'annee_academique_id', 'semestre_id', 'session'], 'pv_unique_combinaison');
        });

        Schema::table('proces_verbaux', function (Blueprint $table) {
            $table->dropUnique('pv_unique_combinaison_classe');
            $table->dropConstrainedForeignId('classe_id');
        });
    }
};
