<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

// PROJETS-001 (SGT #394) — journal des décisions, en ajout seul (revues BDD B14 et sécurité E7).
class ProjetEvenement extends Model
{
    protected $table = 'projets_evenements';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['avant' => 'array', 'apres' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Journal en ajout seul.'));
        static::deleting(fn () => throw new LogicException('Journal en ajout seul.'));
    }

    public function auteur() { return $this->belongsTo(User::class, 'auteur_id'); }
    public function projet() { return $this->belongsTo(Projet::class); }

    public function libelleAction(): string
    {
        return [
            'projet_cree' => 'Projet créé', 'projet_modifie' => 'Projet modifié', 'projet_statut' => 'Statut du projet changé',
            'projet_fusionne' => 'Projet fusionné', 'sprint_cree' => 'Sprint planifié', 'sprint_propose' => 'Sprint proposé', 'sprint_accepte' => 'Sprint du plan accepté',
            'sprint_ecarte' => 'Sprint proposé écarté', 'tache_sprint_change' => 'Tâche changée de sprint', 'sprint_modifie' => 'Sprint modifié',
            'sprint_demarre' => 'Sprint démarré', 'sprint_valide' => 'Sprint validé', 'sprint_valide_force' => 'Sprint validé (forcé)',
            'sprint_statut' => 'Statut du sprint changé', 'sprint_evalue' => 'Sprint évalué',
            'reajustement_propose' => 'Réajustement proposé', 'reajustement_accepte' => 'Réajustement accepté',
            'reajustement_refuse' => 'Réajustement refusé', 'reajustement_integre' => 'Réajustement intégré',
            'tache_rattachee' => 'Tâche rattachée', 'tache_deplacee' => 'Tâche changée de projet',
            'tache_hors_plan' => 'Tâche ajoutée hors plan',
        ][$this->action] ?? $this->action;
    }
}
