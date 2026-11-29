<?php

namespace App\Http\Controllers;

use App\Enums\ImageEtablissement;
use App\Models\Parametre;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Affiche une image de l'établissement : /etablissement/logo ou
 * /etablissement/connexion (RG29, RG30).
 *
 * Adresse publique, car ces images apparaissent sur la page de connexion,
 * avant que l'utilisateur soit connecté. Les fichiers restent sur le disque
 * privé (comme les PV) : seule cette méthode les sert, et seulement eux.
 * Laravel convertit {image} en ImageEtablissement ; une autre valeur donne 404.
 * Le navigateur peut garder l'image un jour en mémoire (Cache-Control).
 */
class ImageEtablissementController extends Controller
{
    public function __invoke(ImageEtablissement $image): StreamedResponse
    {
        $chemin = Parametre::lire($image->cle());

        abort_if($chemin === null || ! Storage::disk('local')->exists($chemin), 404);

        return Storage::disk('local')->response($chemin, null, [
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
