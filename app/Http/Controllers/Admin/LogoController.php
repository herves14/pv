<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LogoRequest;
use App\Models\Parametre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * L'admin téléverse ou retire le logo de l'école depuis son tableau de bord (RG29).
 * Le logo s'affiche ensuite dans l'en-tête de toutes les pages, sur la page
 * de connexion, sur les pages d'erreur et comme icône de l'onglet.
 */
class LogoController extends Controller
{
    private const DOSSIER = 'etablissement';

    public function update(LogoRequest $request): RedirectResponse
    {
        $ancien = Parametre::lire(Parametre::LOGO);

        // Nom aléatoire : chaque nouveau logo a une adresse différente.
        $fichier = $request->file('logo');
        $chemin = $fichier->storeAs(self::DOSSIER, 'logo-'.Str::uuid().'.'.$fichier->extension(), 'local');

        Parametre::ecrire(Parametre::LOGO, $chemin);

        // L'ancien fichier n'est supprimé qu'une fois le nouveau enregistré.
        if ($ancien !== null) {
            Storage::disk('local')->delete($ancien);
        }

        return back()->with('succes', 'Le logo de l\'école a été mis à jour.');
    }

    public function destroy(): RedirectResponse
    {
        $chemin = Parametre::lire(Parametre::LOGO);

        if ($chemin !== null) {
            Storage::disk('local')->delete($chemin);
            Parametre::ecrire(Parametre::LOGO, null);
        }

        return back()->with('succes', 'Le logo a été retiré.');
    }
}
