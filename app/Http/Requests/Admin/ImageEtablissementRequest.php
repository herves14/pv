<?php

namespace App\Http\Requests\Admin;

use App\Enums\ImageEtablissement;
use App\Http\Requests\RequeteFormulaire;

/**
 * Téléversement d'une image de l'établissement (RG29, RG30).
 * Formats PNG, JPG ou WebP ; taille et dimensions selon l'image (voir
 * ImageEtablissement). Le SVG est refusé : il peut contenir du code
 * JavaScript, ce qui serait une faille sur toutes les pages.
 */
class ImageEtablissementRequest extends RequeteFormulaire
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    /** L'image visée par l'adresse (logo ou connexion). « image() » est déjà pris par Laravel. */
    private function imageCible(): ImageEtablissement
    {
        return $this->route('image');
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:'.$this->imageCible()->tailleMaxKo(), $this->imageCible()->dimensions()],
        ];
    }

    public function attributes(): array
    {
        return ['image' => 'image'];
    }

    public function messages(): array
    {
        $max = $this->imageCible()->tailleMaxKo() / 1024;

        return [
            'image.image' => 'Le fichier doit être une image.',
            'image.mimes' => 'L\'image doit être au format PNG, JPG ou WebP.',
            'image.max' => "L'image ne doit pas dépasser {$max} Mo.",
            'image.dimensions' => $this->imageCible() === ImageEtablissement::Logo
                ? 'Le logo doit mesurer entre 32 et 4 000 pixels de côté.'
                : 'L\'image doit mesurer au moins 600 × 400 pixels (et au plus 6 000).',
        ] + parent::messages();
    }
}
