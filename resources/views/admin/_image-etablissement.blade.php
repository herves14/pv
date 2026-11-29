{{--
|--------------------------------------------------------------------------
| Bloc d'une image de l'établissement, sur le tableau de bord (RG29, RG30)
|--------------------------------------------------------------------------
| Paramètre : $image = App\Enums\ImageEtablissement::Logo ou ::Connexion.
| Aperçu de l'image actuelle, formulaire pour la remplacer, bouton pour la
| retirer. Contrôleur : Admin\ImageEtablissementController.
| Validation : Admin\ImageEtablissementRequest (format, taille, dimensions).
|   Logo      -> en-tête de toutes les pages, connexion, erreurs, onglet.
|   Connexion -> grande image à gauche de la page de connexion (ordinateur).
--}}
@php
    $url = App\Support\Etablissement::imageUrl($image);
    $idChamp = 'image-'.$image->value;
@endphp

<div class="carte image-etablissement">
    <h3 class="image-etablissement__titre">{{ $image->libelle() }}</h3>

    <div @class(['image-etablissement__apercu', 'image-etablissement__apercu--photo' => $image === App\Enums\ImageEtablissement::Connexion])>
        @if ($url)
            <img src="{{ $url }}" alt="{{ $image->libelle() }} actuelle">
        @else
            <span class="texte-discret">Aucune image pour le moment</span>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.etablissement.update', $image) }}" enctype="multipart/form-data" class="image-etablissement__formulaire">
        @csrf
        {{-- Le nom du champ est « image » pour les deux blocs ; son id les distingue --}}
        <div @class(['champ', 'champ--erreur' => $errors->has('image') && old('_image') === $image->value])>
            <label class="champ__libelle" for="{{ $idChamp }}">{{ $url ? 'Remplacer l\'image' : 'Téléverser une image' }}</label>
            <input type="hidden" name="_image" value="{{ $image->value }}">
            <input id="{{ $idChamp }}" name="image" type="file" accept="image/png,image/jpeg,image/webp" required>
            <p class="champ__aide">{{ $image->aide() }}</p>
        </div>
        <div class="formulaire__actions">
            <button type="submit" class="bouton">Enregistrer</button>
        </div>
    </form>

    @if ($url)
        <form method="POST" action="{{ route('admin.etablissement.destroy', $image) }}" data-confirmer="Retirer : {{ $image->libelle() }} ?">
            @csrf
            @method('DELETE')
            <button type="submit" class="bouton--lien bouton--danger">Retirer l'image</button>
        </form>
    @endif
</div>
