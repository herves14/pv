<?php

namespace App\Http\Controllers;

use App\Models\Parametre;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Affiche le logo de l'école (RG29) : adresse publique /logo.
 *
 * Publique car le logo apparaît aussi sur la page de connexion, avant
 * que l'utilisateur soit connecté. Le fichier reste sur le disque privé
 * (comme les PV) : seule cette méthode le sert, et seulement lui.
 * Le navigateur peut le garder un jour en mémoire (Cache-Control).
 */
class LogoController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $chemin = Parametre::lire(Parametre::LOGO);

        abort_if($chemin === null || ! Storage::disk('local')->exists($chemin), 404);

        return Storage::disk('local')->response($chemin, null, [
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
