<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Spécialité d'une filière (RG27), ex. IG -> ARI, API.
 * « niveau » = année d'étude où les étudiants se répartissent (souvent 3).
 */
class Specialite extends Model
{
    use HasFactory;

    protected $fillable = ['filiere_id', 'code', 'libelle', 'niveau'];

    protected function casts(): array
    {
        return ['niveau' => 'integer'];
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    /** Classes qui suivent cette spécialité (ex. IG3-ARI, IG3-ARI/B). */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    /** « ARI · Administration des Réseaux Informatiques » */
    public function getNomCompletAttribute(): string
    {
        return $this->code.' · '.$this->libelle;
    }
}
