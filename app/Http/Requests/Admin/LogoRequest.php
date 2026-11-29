<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RequeteFormulaire;

/**
 * Téléversement du logo de l'école (RG29).
 * PNG, JPG ou WebP, 2 Mo au maximum. Le SVG est refusé : il peut contenir
 * du code JavaScript, ce qui serait une faille sur toutes les pages.
 */
class LogoRequest extends RequeteFormulaire
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    public function rules(): array
    {
        return [
            'logo' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=32,min_height=32,max_width=4000,max_height=4000'],
        ];
    }

    public function attributes(): array
    {
        return ['logo' => 'logo'];
    }

    public function messages(): array
    {
        return [
            'logo.image' => 'Le logo doit être une image.',
            'logo.mimes' => 'Le logo doit être au format PNG, JPG ou WebP.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
            'logo.dimensions' => 'Le logo doit mesurer entre 32 et 4 000 pixels de côté.',
        ] + parent::messages();
    }
}
