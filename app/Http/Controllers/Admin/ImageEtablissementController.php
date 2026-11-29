<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ImageEtablissement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImageEtablissementRequest;
use App\Models\Parametre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Depuis son tableau de bord, l'admin téléverse, remplace ou retire
 * les images de l'établissement (RG29 logo, RG30 image de connexion).
 * Même code pour les deux : la différence est décrite dans ImageEtablissement.
 */
class ImageEtablissementController extends Controller
{
    private const DOSSIER = 'etablissement';

    public function update(ImageEtablissementRequest $request, ImageEtablissement $image): RedirectResponse
    {
        $ancien = Parametre::lire($image->cle());

        // Nom aléatoire : chaque nouvelle image a une adresse différente.
        $fichier = $request->file('image');
        $chemin = $fichier->storeAs(self::DOSSIER, $image->value.'-'.Str::uuid().'.'.$fichier->extension(), 'local');

        Parametre::ecrire($image->cle(), $chemin);

        // L'ancien fichier n'est supprimé qu'une fois le nouveau enregistré.
        if ($ancien !== null) {
            Storage::disk('local')->delete($ancien);
        }

        return back()->with('succes', $image->libelle().' : image mise à jour.');
    }

    public function destroy(ImageEtablissement $image): RedirectResponse
    {
        $chemin = Parametre::lire($image->cle());

        if ($chemin !== null) {
            Storage::disk('local')->delete($chemin);
            Parametre::ecrire($image->cle(), null);
        }

        return back()->with('succes', $image->libelle().' : image retirée.');
    }
}
