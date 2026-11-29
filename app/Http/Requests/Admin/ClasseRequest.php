<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RequeteFormulaire;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Specialite;
use Illuminate\Validation\Validator;

/**
 * Ajout / modification d'une classe (RG28).
 *
 * Contrôles :
 *  - groupe facultatif, en majuscules (A, B, C…) ;
 *  - la spécialité, si elle est choisie, appartient à la même filière et
 *    commence au même niveau (pas de spécialité ARI en IG1) ;
 *  - le libellé obtenu (« IG1/A ») n'existe pas déjà.
 */
class ClasseRequest extends RequeteFormulaire
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    protected function prepareForValidation(): void
    {
        $groupe = mb_strtoupper(trim((string) $this->input('groupe')));
        $this->merge(['groupe' => $groupe === '' ? null : $groupe]);
    }

    public function rules(): array
    {
        return [
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
            'niveau' => ['required', 'integer', 'min:1', 'max:5'],
            'specialite_id' => ['nullable', 'integer', 'exists:specialites,id'],
            'groupe' => ['nullable', 'string', 'max:5', 'regex:/^[A-Z0-9]+$/'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $filiere = Filiere::find($this->integer('filiere_id'));
                $specialite = $this->filled('specialite_id') ? Specialite::find($this->integer('specialite_id')) : null;

                if ($specialite && $specialite->filiere_id !== $filiere->id) {
                    $validator->errors()->add('specialite_id', "La spécialité {$specialite->code} n'appartient pas à la filière {$filiere->code}.");

                    return;
                }
                if ($specialite && $specialite->niveau !== $this->integer('niveau')) {
                    $validator->errors()->add('specialite_id', "La spécialité {$specialite->code} concerne la {$specialite->niveau}e année.");

                    return;
                }

                // Même calcul que le modèle : on refuse un libellé déjà pris.
                $libelle = Classe::composerLibelle($filiere->code, $this->integer('niveau'), $specialite?->code, $this->input('groupe'));
                $existe = Classe::where('libelle', $libelle)
                    ->when($this->route('classe'), fn ($q, $classe) => $q->whereKeyNot($classe->id))
                    ->exists();

                if ($existe) {
                    $validator->errors()->add('groupe', "La classe {$libelle} existe déjà.");
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['filiere_id' => 'filière', 'niveau' => 'année d\'étude', 'specialite_id' => 'spécialité', 'groupe' => 'groupe'];
    }

    public function messages(): array
    {
        return ['groupe.regex' => 'Le groupe s\'écrit avec des lettres ou des chiffres (ex. A).'] + parent::messages();
    }
}
