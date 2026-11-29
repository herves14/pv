<?php

namespace App\Support;

use App\Models\Parametre;
use Illuminate\Support\Facades\Storage;

/**
 * Informations sur l'établissement utilisées par les vues (RG29).
 *
 * Etablissement::logoUrl() renvoie l'adresse du logo téléversé par l'admin,
 * ou null s'il n'y en a pas (les vues affichent alors la pastille « PV »).
 * Le « ?v=... » change quand le logo change : le navigateur ne garde pas
 * l'ancien en mémoire.
 */
class Etablissement
{
    public static function logoUrl(): ?string
    {
        $chemin = Parametre::lire(Parametre::LOGO);

        if ($chemin === null || ! Storage::disk('local')->exists($chemin)) {
            return null;
        }

        return route('logo', ['v' => substr(md5($chemin), 0, 8)]);
    }
}
