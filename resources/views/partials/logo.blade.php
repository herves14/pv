{{--
|--------------------------------------------------------------------------
| Logo de l'école (RG29)
|--------------------------------------------------------------------------
| Affiche l'image téléversée par l'admin depuis son tableau de bord ;
| à défaut, la pastille bleue « PV ».
| Paramètre facultatif : $grand = true pour la page de connexion et les erreurs.
| L'image est décorative (alt="") car le nom de l'application est écrit à côté.
--}}
@php($logoUrl = App\Support\Etablissement::logoUrl())

@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="" @class(['logo__image', 'logo__image--grande' => $grand ?? false])>
@else
    <span @class(['logo__pastille', 'logo__pastille--grande' => $grand ?? false]) aria-hidden="true">PV</span>
@endif
