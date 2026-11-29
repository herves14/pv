<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Semestre S1 à S6 (RG10). « ordre » fixe l'ordre d'affichage des onglets.
 *
 * Le niveau (année d'étude) se déduit de l'ordre : 2 semestres par année.
 *   S1, S2 -> 1re année ; S3, S4 -> 2e année ; S5, S6 -> 3e année.
 * Il sert à vérifier qu'un PV de S5 n'est pas rattaché à une classe de 1re année.
 */
class Semestre extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'libelle', 'ordre'];

    public function procesVerbaux(): HasMany
    {
        return $this->hasMany(ProcesVerbal::class);
    }

    /** $semestre->niveau : 1, 2 ou 3. */
    public function getNiveauAttribute(): int
    {
        return (int) ceil($this->ordre / 2);
    }

    /** Semestre::ordonnes() : S1, S2, S3… */
    public function scopeOrdonnes(Builder $query): Builder
    {
        return $query->orderBy('ordre');
    }
}
