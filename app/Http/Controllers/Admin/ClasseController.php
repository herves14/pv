<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClasseRequest;
use App\Models\Classe;
use App\Models\Filiere;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * RG28 : l'admin gère les classes / groupes de chaque filière
 * (IG1/A, IG1/C, IG3-ARI…). Le libellé est calculé par le modèle Classe.
 * Une classe qui a des PV ne peut pas être supprimée (RG11).
 */
class ClasseController extends Controller
{
    public function index(Request $request): View
    {
        $classes = Classe::with(['filiere', 'specialite'])
            ->withCount('procesVerbaux')
            ->when($request->integer('filiere'), fn ($q, $id) => $q->where('filiere_id', $id))
            ->orderBy('libelle')
            ->paginate(30)
            ->withQueryString();

        return view('admin.classes.index', [
            'classes' => $classes,
            'filieres' => Filiere::parCode()->get(),
            'filiereFiltre' => $request->integer('filiere') ?: null,
        ]);
    }

    public function create(Request $request): View
    {
        $classe = new Classe(['filiere_id' => $request->integer('filiere') ?: null, 'niveau' => 1]);

        return view('admin.classes.formulaire', $this->listes() + ['classe' => $classe]);
    }

    public function store(ClasseRequest $request): RedirectResponse
    {
        $classe = Classe::create($request->validated());

        return redirect()->route('admin.classes.index', ['filiere' => $classe->filiere_id])
            ->with('succes', "La classe {$classe->libelle} a été ajoutée.");
    }

    public function edit(Classe $classe): View
    {
        return view('admin.classes.formulaire', $this->listes() + ['classe' => $classe]);
    }

    public function update(ClasseRequest $request, Classe $classe): RedirectResponse
    {
        // Avec des PV, changer la filière ou le niveau rendrait ces PV incohérents (RG28).
        $changeDePlace = $request->integer('filiere_id') !== $classe->filiere_id
            || $request->integer('niveau') !== $classe->niveau;

        if ($changeDePlace && $classe->procesVerbaux()->exists()) {
            return back()->withInput()->with('erreur', 'Cette classe a déjà des PV : sa filière et son année ne peuvent plus changer.');
        }

        $classe->update($request->validated());

        return redirect()->route('admin.classes.index', ['filiere' => $classe->filiere_id])
            ->with('succes', "La classe {$classe->libelle} a été modifiée.");
    }

    public function destroy(Classe $classe): RedirectResponse
    {
        if ($classe->procesVerbaux()->exists()) {
            return back()->with('erreur', 'Impossible : cette classe a des PV (RG11).');
        }

        $classe->delete();

        return redirect()->route('admin.classes.index')->with('succes', "La classe {$classe->libelle} a été supprimée.");
    }

    /** Filières, avec leurs spécialités, pour les listes du formulaire. */
    private function listes(): array
    {
        return ['filieres' => Filiere::parCode()->with(['specialites' => fn ($q) => $q->orderBy('code')])->get()];
    }
}
