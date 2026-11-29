<?php

namespace App\Support;

use App\Enums\ImageEtablissement;
use App\Models\Parametre;
use Illuminate\Support\Facades\Storage;

/**
 * Informations sur l'établissement utilisées par les vues (RG29, RG30).
 *
 *   Etablissement::logoUrl()                       -> logo, ou null
 *   Etablissement::imageUrl(ImageEtablissement::Connexion) -> image de connexion, ou null
 *
 * null = pas d'image téléversée : les vues affichent alors la version par
 * défaut (pastille « PV », page de connexion centrée).
 * Le « ?v=... » change quand l'image change : le navigateur ne garde pas
 * l'ancienne en mémoire.
 */
class Etablissement
{
    public static function imageUrl(ImageEtablissement $image): ?string
    {
        $chemin = Parametre::lire($image->cle());

        if ($chemin === null || ! Storage::disk('local')->exists($chemin)) {
            return null;
        }

        return route('etablissement.image', ['image' => $image, 'v' => substr(md5($chemin), 0, 8)]);
    }

    public static function logoUrl(): ?string
    {
        return self::imageUrl(ImageEtablissement::Logo);
    }
}
