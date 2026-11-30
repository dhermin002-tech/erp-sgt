<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// PROJETS-001 (SGT #394) — sprint d'un projet : plan de conception ou ajout par réajustement.
// Son évaluation (score, verdict) est une revue (revues_doyens.sprint_id), jamais une copie ici.
class Sprint extends Model
{
    use SoftDeletes;

    // statut, valide_par, valide_le, validation_forcee : uniquement par App\Services\GestionProjets.
    protected $fillable = [
        'titre', 'objectif', 'date_debut_prevue', 'date_fin_prevue', 'date_debut_reelle', 'date_fin_reelle',
    ];

    protected function casts(): array
    {
        return [
            'date_debut_prevue' => 'date', 'date_fin_prevue' => 'date',
            'date_debut_reelle' => 'date', 'date_fin_reelle' => 'date',
            'valide_le' => 'datetime', 'validation_forcee' => 'boolean',
        ];
    }

    public function projet()       { return $this->belongsTo(Projet::class); }
    public function taches()       { return $this->hasMany(Tache::class); }
    public function reajustement() { return $this->belongsTo(Reajustement::class); }
    public function revues()       { return $this->hasMany(RevueDoyen::class)->orderByDesc('revue_le'); }
    public function validePar()    { return $this->belongsTo(User::class, 'valide_par'); }

    public function libelleStatut(): string
    {
        return config("projets.statuts_sprint.{$this->statut}", $this->statut);
    }

    public function estClos(): bool
    {
        return $this->statut === 'valide';
    }

    /** Plan déposé par le project-agent, pas encore accepté par le manager (AUD-005). */
    public function estPropose(): bool
    {
        return $this->statut === 'propose';
    }

    public function reference(): string
    {
        return 'S' . $this->numero;
    }

    /** Dernière évaluation chiffrée (revue liée au sprint). */
    public function derniereEvaluation(): ?RevueDoyen
    {
        return $this->relationLoaded('revues') ? $this->revues->first() : $this->revues()->first();
    }
}
