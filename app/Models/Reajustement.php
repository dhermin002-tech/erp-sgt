<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// PROJETS-001 (SGT #394) — ajout, modification, report ou retrait décidé en cours de projet.
// Référence RAJ-<CODE>-NNN figée à la création (revue BDD B6). Décision : manager seul (E1, R7).
class Reajustement extends Model
{
    use SoftDeletes;

    // statut, decide_par, decide_le, motif_decision, numero, reference : uniquement par GestionProjets.
    protected $fillable = [
        'type', 'titre', 'motif', 'perimetre', 'sprint_id', 'impact_delai_jours', 'impact_budget_fcfa',
    ];

    protected function casts(): array
    {
        return [
            'decide_le' => 'datetime',
            'impact_delai_jours' => 'integer',
            'impact_budget_fcfa' => 'integer',
        ];
    }

    public function projet()     { return $this->belongsTo(Projet::class); }
    public function sprint()     { return $this->belongsTo(Sprint::class); }
    public function taches()     { return $this->hasMany(Tache::class); }
    public function proposePar() { return $this->belongsTo(User::class, 'propose_par'); }
    public function decidePar()  { return $this->belongsTo(User::class, 'decide_par'); }

    public function scopeADecider($q)
    {
        return $q->where('statut', 'propose');
    }

    public function libelleStatut(): string
    {
        return $this->statut === 'propose' ? 'À décider' : config("projets.statuts_reajustement.{$this->statut}", $this->statut);
    }

    public function libelleType(): string
    {
        return config("projets.types_reajustement.{$this->type}", $this->type);
    }

    public function estAccepte(): bool
    {
        return in_array($this->statut, ['accepte', 'integre'], true);
    }
}
