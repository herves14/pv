<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Réglages de l'établissement (table parametres, clé -> valeur).
 *
 * Utilisation :
 *   Parametre::lire('logo_chemin');            // null si absent
 *   Parametre::ecrire('logo_chemin', $chemin);
 * Les clés des images sont définies dans App\Enums\ImageEtablissement.
 *
 * Les valeurs sont gardées en cache : le logo s'affiche sur chaque page,
 * on évite donc une requête SQL à chaque affichage. Le cache est vidé
 * à chaque écriture.
 */
class Parametre extends Model
{
    protected $table = 'parametres';

    protected $primaryKey = 'cle';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['cle', 'valeur'];

    public static function lire(string $cle): ?string
    {
        try {
            return Cache::rememberForever('parametre.'.$cle, fn () => static::find($cle)?->valeur);
        } catch (Throwable) {
            // Base indisponible (ex. page d'erreur 500) : on affiche sans le réglage.
            return null;
        }
    }

    public static function ecrire(string $cle, ?string $valeur): void
    {
        static::updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
        Cache::forget('parametre.'.$cle);
    }
}
