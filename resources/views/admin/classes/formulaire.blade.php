{{--
|--------------------------------------------------------------------------
| Ajouter ou modifier une classe (RG28)
|--------------------------------------------------------------------------
| Le libellé (« IG1/A », « IG3-ARI/B ») est calculé automatiquement à partir
| de la filière, de l'année, de la spécialité et du groupe ; l'aperçu en bas
| du formulaire le montre avant l'enregistrement (public/js/app.js).
| La liste des spécialités ne montre que celles de la filière et de l'année
| choisies (mêmes listes liées que le formulaire d'ajout de PV).
| Validation : Admin\ClasseRequest.
--}}
@extends('layouts.app')

@php($creation = ! $classe->exists)

@section('titre', $creation ? 'Ajouter une classe' : 'Modifier la classe')

@section('contenu')
    @include('partials.fil-ariane', ['etapes' => [
        ['libelle' => 'Classes et groupes', 'url' => route('admin.classes.index')],
        ['libelle' => $creation ? 'Ajouter' : $classe->libelle],
    ]])

    <x-en-tete-page :titre="$creation ? 'Ajouter une classe' : 'Modifier la classe '.$classe->libelle" />

    <form method="POST" class="formulaire formulaire--etroit" data-apercu-classe
          action="{{ $creation ? route('admin.classes.store') : route('admin.classes.update', $classe) }}">
        @csrf
        @unless ($creation) @method('PUT') @endunless

        <div class="groupe-champs">
            <x-champ nom="filiere_id" libelle="Filière">
                <select id="filiere_id" name="filiere_id" required data-choix-filiere>
                    <option value="">Choisir une filière</option>
                    @foreach ($filieres as $filiere)
                        <option value="{{ $filiere->id }}" data-code="{{ $filiere->code }}" @selected((int) old('filiere_id', $classe->filiere_id) === $filiere->id)>{{ $filiere->nom_complet }}</option>
                    @endforeach
                </select>
            </x-champ>

            <x-champ nom="niveau" libelle="Année d'étude">
                <select id="niveau" name="niveau" required data-choix-niveau>
                    @for ($n = 1; $n <= 5; $n++)
                        <option value="{{ $n }}" data-niveau="{{ $n }}" @selected((int) old('niveau', $classe->niveau) === $n)>{{ $n === 1 ? '1re' : $n.'e' }} année</option>
                    @endfor
                </select>
            </x-champ>
        </div>

        <div class="groupe-champs">
            <x-champ nom="specialite_id" libelle="Spécialité" :facultatif="true" aide="Seulement pour les années à spécialité (ex. IG3).">
                <select id="specialite_id" name="specialite_id" data-liee>
                    <option value="">Aucune</option>
                    @foreach ($filieres as $filiere)
                        @if ($filiere->specialites->isNotEmpty())
                            <optgroup label="{{ $filiere->code }}" data-filiere="{{ $filiere->id }}">
                                @foreach ($filiere->specialites as $specialite)
                                    <option value="{{ $specialite->id }}" data-niveau="{{ $specialite->niveau }}" data-code="{{ $specialite->code }}"
                                            @selected((int) old('specialite_id', $classe->specialite_id) === $specialite->id)>{{ $specialite->nom_complet }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </x-champ>

            <x-champ nom="groupe" libelle="Groupe" :facultatif="true" aide="Une lettre ou un chiffre, ex. A ou C.">
                <input id="groupe" name="groupe" type="text" value="{{ old('groupe', $classe->groupe) }}" maxlength="5" class="champ--majuscules" autocomplete="off">
            </x-champ>
        </div>

        <p class="apercu-classe">Libellé de la classe : <strong data-apercu>{{ $classe->libelle ?? '—' }}</strong></p>

        <div class="formulaire__actions">
            <button type="submit" class="bouton">{{ $creation ? 'Ajouter la classe' : 'Enregistrer' }}</button>
            <a href="{{ route('admin.classes.index') }}" class="bouton bouton--secondaire">Annuler</a>
        </div>
    </form>
@endsection
