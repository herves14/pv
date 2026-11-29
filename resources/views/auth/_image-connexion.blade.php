{{--
|--------------------------------------------------------------------------
| Image de la page de connexion (RG30)
|--------------------------------------------------------------------------
| Téléversée par l'admin depuis son tableau de bord.
| Ordinateur : colonne de gauche, l'image remplit toute la hauteur.
| Téléphone et tablette : bandeau en haut de la carte.
| object-fit: cover (CSS) recadre l'image sans la déformer, quelle que soit
| sa forme. Image décorative : alt vide, les lecteurs d'écran l'ignorent.
| Paramètre : $url = adresse de l'image.
--}}
<div class="connexion__image">
    <img src="{{ $url }}" alt="">
</div>
