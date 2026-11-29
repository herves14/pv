{{--
|--------------------------------------------------------------------------
| Ajouter ou modifier une spécialité (RG27)
|--------------------------------------------------------------------------
| Validation : Admin\SpecialiteRequest (code en majuscules, unique dans la filière).
--}}
@extends('layouts.app')

@php($creation = ! $specialite->exists)

@section('titre', $creation ? 'Ajouter une spécialité' : 'Modifier la spécialité')

@section('contenu')
    @include('partials.fil-ariane', ['etapes' => [
        ['libelle' => 'Spécialités', 'url' => route('admin.specialites.index')],
        ['libelle' => $creation ? 'Ajouter' : $specialite->code],
    ]])

    <x-en-tete-page :titre="$creation ? 'Ajouter une spécialité' : 'Modifier la spécialité '.$specialite->code" />

    <form method="POST" class="formulaire formulaire--etroit"
          action="{{ $creation ? route('admin.specialites.store') : route('admin.specialites.update', $specialite) }}">
        @csrf
        @unless ($creation) @method('PUT') @endunless

        <x-champ nom="filiere_id" libelle="Filière">
            <select id="filiere_id" name="filiere_id" required>
                <option value="">Choisir une filière</option>
                @foreach ($filieres as $filiere)
                    <option value="{{ $filiere->id }}" @selected((int) old('filiere_id', $specialite->filiere_id) === $filiere->id)>{{ $filiere->nom_complet }}</option>
                @endforeach
            </select>
        </x-champ>

        <div class="groupe-champs">
            <x-champ nom="code" libelle="Code" aide="Sigle court, ex. ARI.">
                <input id="code" name="code" type="text" value="{{ old('code', $specialite->code) }}" maxlength="20" required class="champ--majuscules">
            </x-champ>

            <x-champ nom="niveau" libelle="À partir de l'année" aide="Souvent la 3e année.">
                <input id="niveau" name="niveau" type="number" min="1" max="5" value="{{ old('niveau', $specialite->niveau) }}" required>
            </x-champ>
        </div>

        <x-champ nom="libelle" libelle="Nom complet">
            <input id="libelle" name="libelle" type="text" value="{{ old('libelle', $specialite->libelle) }}" maxlength="150" required
                   placeholder="Ex. : Administration des Réseaux Informatiques">
        </x-champ>

        <div class="formulaire__actions">
            <button type="submit" class="bouton">{{ $creation ? 'Ajouter la spécialité' : 'Enregistrer' }}</button>
            <a href="{{ route('admin.specialites.index') }}" class="bouton bouton--secondaire">Annuler</a>
        </div>
    </form>
@endsection
