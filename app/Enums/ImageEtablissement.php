<?php

namespace App\Enums;

/**
 * Les images de l'établissement que l'admin peut téléverser (RG29, RG30).
 *
 *   Logo      : en-tête de toutes les pages, connexion, erreurs, onglet.
 *   Connexion : grande image affichée à gauche de la page de connexion.
 *
 * Chaque image a sa clé dans la table parametres, sa taille maximale et
 * ses dimensions. Ajouter une image plus tard = ajouter un cas ici.
 * Dans les adresses, on utilise la valeur : /etablissement/logo, /etablissement/connexion.
 */
enum ImageEtablissement: string
{
    case Logo = 'logo';
    case Connexion = 'connexion';

    /** Clé de la table parametres où est rangé le chemin du fichier. */
    public function cle(): string
    {
        return match ($this) {
            self::Logo => 'logo_chemin',
            self::Connexion => 'image_connexion_chemin',
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Logo => 'Logo de l\'école',
            self::Connexion => 'Image de la page de connexion',
        };
    }

    /** Texte d'aide affiché sous le champ de téléversement. */
    public function aide(): string
    {
        return match ($this) {
            self::Logo => 'PNG, JPG ou WebP, 2 Mo au maximum. Un fond transparent (PNG) rend mieux.',
            self::Connexion => 'JPG, PNG ou WebP, 5 Mo au maximum. Une photo verticale ou carrée, au moins 600 × 400 px (ex. la façade de l\'école).',
        };
    }

    /** Taille maximale en Ko. */
    public function tailleMaxKo(): int
    {
        return match ($this) {
            self::Logo => 2048,
            self::Connexion => 5120,
        };
    }

    /** Règle Laravel « dimensions » : bornes en pixels. */
    public function dimensions(): string
    {
        return match ($this) {
            self::Logo => 'dimensions:min_width=32,min_height=32,max_width=4000,max_height=4000',
            self::Connexion => 'dimensions:min_width=600,min_height=400,max_width=6000,max_height=6000',
        };
    }
}
