<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RequeteFormulaire;
use Illuminate\Validation\Rule;

/** Ajout / modification d'une spécialité (RG27 : code unique dans sa filière). */
class SpecialiteRequest extends RequeteFormulaire
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    /** Le code est mis en majuscules : « ari » devient « ARI ». */
    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
    }

    public function rules(): array
    {
        return [
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/',
                Rule::unique('specialites', 'code')
                    ->where('filiere_id', $this->integer('filiere_id'))
                    ->ignore($this->route('specialite')),
            ],
            'libelle' => ['required', 'string', 'max:150'],
            'niveau' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    public function attributes(): array
    {
        return ['filiere_id' => 'filière', 'code' => 'code', 'libelle' => 'nom complet', 'niveau' => 'année d\'étude'];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Le code ne contient que des lettres et des chiffres (ex. ARI).'] + parent::messages();
    }
}
