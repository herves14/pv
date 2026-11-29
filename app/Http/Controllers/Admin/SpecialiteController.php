<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SpecialiteRequest;
use App\Models\Filiere;
use App\Models\Specialite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * RG27 : l'admin gère les spécialités de chaque filière
 * (ex. IG -> ARI, API à partir de la 3e année).
 * Une spécialité utilisée par une classe ne peut pas être supprimée (RG11).
 */
class SpecialiteController extends Controller
{
    public function index(Request $request): View
    {
        $specialites = Specialite::with('filiere')
            ->withCount('classes')
            ->when($request->integer('filiere'), fn ($q, $id) => $q->where('filiere_id', $id))
            ->orderBy(Filiere::select('code')->whereColumn('filieres.id', 'specialites.filiere_id'))
            ->orderBy('code')
            ->get();

        return view('admin.specialites.index', [
            'specialites' => $specialites,
            'filieres' => Filiere::parCode()->get(),
            'filiereFiltre' => $request->integer('filiere') ?: null,
        ]);
    }

    public function create(Request $request): View
    {
        $specialite = new Specialite(['filiere_id' => $request->integer('filiere') ?: null, 'niveau' => 3]);

        return view('admin.specialites.formulaire', ['specialite' => $specialite, 'filieres' => Filiere::parCode()->get()]);
    }

    public function store(SpecialiteRequest $request): RedirectResponse
    {
        $specialite = Specialite::create($request->validated());

        return redirect()->route('admin.specialites.index')->with('succes', "La spécialité {$specialite->code} a été ajoutée.");
    }

    public function edit(Specialite $specialite): View
    {
        return view('admin.specialites.formulaire', ['specialite' => $specialite, 'filieres' => Filiere::parCode()->get()]);
    }

    public function update(SpecialiteRequest $request, Specialite $specialite): RedirectResponse
    {
        $specialite->update($request->validated());

        // Le code de la spécialité fait partie du libellé des classes (IG3-ARI) :
        // on les réenregistre pour recalculer leur libellé.
        $specialite->classes->each->save();

        return redirect()->route('admin.specialites.index')->with('succes', "La spécialité {$specialite->code} a été modifiée.");
    }

    public function destroy(Specialite $specialite): RedirectResponse
    {
        if ($specialite->classes()->exists()) {
            return back()->with('erreur', 'Impossible : des classes suivent cette spécialité (RG11).');
        }

        $specialite->delete();

        return redirect()->route('admin.specialites.index')->with('succes', 'La spécialité a été supprimée.');
    }
}
