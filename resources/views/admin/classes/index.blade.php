{{--
|--------------------------------------------------------------------------
| Liste des classes / groupes, filtrable par filière (RG28)
|--------------------------------------------------------------------------
| Ex. IG1/A, IG1/C, IG3-ARI. Une classe qui a des PV ne peut pas être supprimée.
| Contrôleur : Admin\ClasseController@index.
--}}
@extends('layouts.app')

@section('titre', 'Classes et groupes')

@section('contenu')
    <x-en-tete-page titre="Classes et groupes" sous-titre="Chaque PV peut être rattaché à une classe : IG1/A, IG1/C, IG3-ARI…">
        <a class="bouton" href="{{ route('admin.classes.create', ['filiere' => $filiereFiltre]) }}">+ Ajouter une classe</a>
    </x-en-tete-page>

    <form method="GET" class="filtres" aria-label="Filtrer les classes">
        <label for="filiere" class="filtres__libelle">Filière</label>
        <select id="filiere" name="filiere" data-envoi-auto>
            <option value="">Toutes les filières</option>
            @foreach ($filieres as $filiere)
                <option value="{{ $filiere->id }}" @selected($filiereFiltre === $filiere->id)>{{ $filiere->code }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="bouton bouton--secondaire">Filtrer</button></noscript>
    </form>

    <div class="tableau">
        <table>
            <thead>
                <tr><th scope="col">Classe</th><th scope="col">Filière</th><th scope="col">Année</th><th scope="col">Spécialité</th><th scope="col">Groupe</th><th scope="col">PV</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($classes as $classe)
                    <tr>
                        <td><strong>{{ $classe->libelle }}</strong></td>
                        <td>{{ $classe->filiere->code }}</td>
                        <td>{{ $classe->niveau }}e année</td>
                        <td>{{ $classe->specialite?->nom_complet ?? '—' }}</td>
                        <td>{{ $classe->groupe ?? '—' }}</td>
                        <td>{{ $classe->proces_verbaux_count }}</td>
                        <td class="tableau__actions">
                            <a href="{{ route('admin.classes.edit', $classe) }}">Modifier</a>
                            @if ($classe->proces_verbaux_count === 0)
                                <form method="POST" action="{{ route('admin.classes.destroy', $classe) }}" data-confirmer="Supprimer la classe {{ $classe->libelle }} ?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bouton--lien bouton--danger">Supprimer</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Aucune classe. Ajoutez par exemple IG1/A et IG1/C.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $classes->links('partials.pagination') }}
@endsection
