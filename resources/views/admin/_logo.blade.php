{{--
|--------------------------------------------------------------------------
| Bloc « Logo de l'école » du tableau de bord (RG29)
|--------------------------------------------------------------------------
| L'admin choisit une image (PNG, JPG ou WebP, 2 Mo au maximum).
| Elle s'affiche ensuite partout : en-tête, page de connexion, pages
| d'erreur et icône de l'onglet du navigateur.
| Contrôleur : Admin\LogoController (update / destroy). Validation : LogoRequest.
--}}
@php($logoUrl = App\Support\Etablissement::logoUrl())

<section class="section" aria-labelledby="titre-logo">
    <h2 id="titre-logo" class="section__titre">Logo de l'école</h2>

    <div class="carte logo-ecole">
        <div class="logo-ecole__apercu">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo actuel de l'école">
            @else
                <span class="logo__pastille logo__pastille--grande" aria-hidden="true">PV</span>
                <span class="texte-discret">Aucun logo pour le moment</span>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.logo.update') }}" enctype="multipart/form-data" class="logo-ecole__formulaire">
            @csrf
            <x-champ nom="logo" :libelle="$logoUrl ? 'Remplacer le logo' : 'Téléverser le logo'"
                     aide="PNG, JPG ou WebP, 2 Mo au maximum. Un fond transparent (PNG) rend mieux.">
                <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" required>
            </x-champ>
            <div class="formulaire__actions">
                <button type="submit" class="bouton">Enregistrer le logo</button>
            </div>
        </form>

        @if ($logoUrl)
            <form method="POST" action="{{ route('admin.logo.destroy') }}" data-confirmer="Retirer le logo de l'école ?">
                @csrf
                @method('DELETE')
                <button type="submit" class="bouton--lien bouton--danger">Retirer le logo</button>
            </form>
        @endif
    </div>
</section>
