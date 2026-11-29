<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Classe (groupe) d'une filière pour une année d'étude (RG28).
 *
 * Exemples de libellés, calculés automatiquement à l'enregistrement :
 *   IG1/A      (filière IG, 1re année, groupe A)
 *   IG3-ARI    (3e année, spécialité ARI, sans groupe)
 *   IG3-API/B  (3e année, spécialité API, groupe B)
 *
 * Un PV peut être rattaché à une classe ; la classe doit être de la même
 * filière que la promotion et du même niveau que le semestre
 * (contrôlé par StoreProcesVerbalRequest).
 */
class Classe extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = ['filiere_id', 'niveau', 'specialite_id', 'groupe'];

    protected function casts(): array
    {
        return ['niveau' => 'integer'];
    }

    /**
     * Avant chaque enregistrement, on recalcule le libellé : il ne peut donc
     * jamais être incohérent avec la filière, le niveau, la spécialité ou le groupe.
     */
    protected static function booted(): void
    {
        static::saving(function (Classe $classe) {
            $classe->libelle = self::composerLibelle(
                Filiere::findOrFail($classe->filiere_id)->code,
                $classe->niveau,
                $classe->specialite_id ? Specialite::findOrFail($classe->specialite_id)->code : null,
                $classe->groupe,
            );
        });
    }

    /** Construit « IG3-ARI/A » à partir de ses morceaux. */
    public static function composerLibelle(string $codeFiliere, int $niveau, ?string $codeSpecialite, ?string $groupe): string
    {
        return $codeFiliere.$niveau
            .($codeSpecialite ? '-'.$codeSpecialite : '')
            .($groupe ? '/'.$groupe : '');
    }

    // ------------------------------------------------------------ Relations

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function specialite(): BelongsTo
    {
        return $this->belongsTo(Specialite::class);
    }

    public function procesVerbaux(): HasMany
    {
        return $this->hasMany(ProcesVerbal::class);
    }

    // --------------------------------------------------------------- Scopes

    /** Tri naturel : filière, puis niveau, puis libellé (IG1/A, IG1/C, IG2/A…). */
    public function scopeOrdonnees(Builder $query): Builder
    {
        return $query->orderBy('niveau')->orderBy('libelle');
    }
}
