{{--
|--------------------------------------------------------------------------
| Page de connexion (UC01) — maquette écran 1
|--------------------------------------------------------------------------
| Contrôleur : Auth\ConnexionController. Après connexion, chaque rôle est
| redirigé vers son espace (RG21). Limite : 5 tentatives par minute.
|
| Si l'admin a téléversé une image de connexion (RG30), la page passe en
| deux colonnes : l'image à gauche (auth/_image-connexion), le formulaire
| à droite. Sur téléphone et tablette, l'image devient un bandeau en haut.
| Sans image, la carte reste seule, centrée.
--}}
@extends('layouts.invite')

@section('titre', 'Connexion')

@section('contenu')
    @php($imageConnexion = App\Support\Etablissement::imageUrl(App\Enums\ImageEtablissement::Connexion))

    <div @class(['connexion', 'connexion--avec-image' => $imageConnexion])>
    @if ($imageConnexion)
        @include('auth._image-connexion', ['url' => $imageConnexion])
    @endif

    <div class="carte carte--connexion">
        <div class="connexion__marque">
            @include('partials.logo', ['grand' => true])
            <h1 class="connexion__titre">{{ config('app.name') }}</h1>
            <p class="connexion__sous-titre">ENEAM · Procès-verbaux de délibération</p>
        </div>

        @include('partials.alertes')

        <form method="POST" action="{{ route('login.tentative') }}" class="formulaire" novalidate>
            @csrf

            <x-champ nom="email" libelle="Adresse e-mail">
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       autocomplete="username" required autofocus
                       @error('email') aria-invalid="true" aria-describedby="email-erreur" @enderror>
            </x-champ>

            <x-champ nom="password" libelle="Mot de passe">
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       @error('password') aria-invalid="true" aria-describedby="password-erreur" @enderror>
            </x-champ>

            <label class="case">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Rester connecté sur cet appareil</span>
            </label>

            <button type="submit" class="bouton bouton--large">Se connecter</button>
        </form>

        <p class="connexion__aide">Mot de passe oublié ? Contactez la direction, qui gère les comptes.</p>
    </div>
    </div>
@endsection
