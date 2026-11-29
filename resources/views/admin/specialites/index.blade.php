{{--
|--------------------------------------------------------------------------
| Liste des spécialités, filtrable par filière (RG27)
|--------------------------------------------------------------------------
| Ex. IG : ARI (Administration des Réseaux Informatiques) et API (Analyse et
| Programmation Informatique), à partir de la 3e année.
| Contrôleur : Admin\SpecialiteController@index.
--}}
@extends('layouts.app')

@section('titre', 'Spécialités')

@section('contenu')
    <x-en-tete-page titre="Spécialités" sous-titre="Options choisies par les étudiants, souvent en 3e année.">
        <a class="bouton" href="{{ route('admin.specialites.create', ['filiere' => $filiereFiltre]) }}">+ Ajouter une spécialité</a>
    </x-en-tete-page>

    <form method="GET" class="filtres" aria-label="Filtrer les spécialités">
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
                <tr><th scope="col">Filière</th><th scope="col">Code</th><th scope="col">Spécialité</th><th scope="col">Année</th><th scope="col">Classes</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($specialites as $specialite)
                    <tr>
                        <td><strong>{{ $specialite->filiere->code }}</strong></td>
                        <td>{{ $specialite->code }}</td>
                        <td>{{ $specialite->libelle }}</td>
                        <td>{{ $specialite->niveau }}e année</td>
                        <td>{{ $specialite->classes_count }}</td>
                        <td class="tableau__actions">
                            <a href="{{ route('admin.specialites.edit', $specialite) }}">Modifier</a>
                            @if ($specialite->classes_count === 0)
                                <form method="POST" action="{{ route('admin.specialites.destroy', $specialite) }}" data-confirmer="Supprimer la spécialité {{ $specialite->code }} ({{ $specialite->filiere->code }}) ?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bouton--lien bouton--danger">Supprimer</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Aucune spécialité.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
