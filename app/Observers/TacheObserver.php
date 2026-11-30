<?php

namespace App\Observers;

use App\Models\Projet;
use App\Models\RapportAgent;
use App\Models\Sprint;
use App\Models\Tache;
use App\Services\SynchroMobile;

class TacheObserver
{
    public function saving(Tache $tache): void
    {
        if ($tache->isDirty('statut')) {
            $tache->terminee_at = $tache->statut === 'termine' ? now() : null;
        }

        // PROJETS-001 : projet_id est la seule source. Filet pour les chemins internes qui n'en
        // donnent pas (contrôleurs déjà validés en amont) : projet existant déduit, sinon
        // « Sans projet » à reclasser. Jamais de création implicite (R1, revue BDD B2).
        if (! $tache->projet_id) {
            $tache->projet_id = (Projet::trouver(Projet::libelleDe($tache->projet, $tache->titre)) ?? Projet::sansProjet())->id;
        }
        if ($tache->isDirty('projet_id')) {
            // Miroir texte = code du projet, jamais le libellé (B1) ; un sprint d'un autre projet est retiré.
            $tache->projet = Projet::withTrashed()->whereKey($tache->projet_id)->value('code');
            if ($tache->sprint_id && (int) Sprint::whereKey($tache->sprint_id)->value('projet_id') !== (int) $tache->projet_id) {
                $tache->sprint_id = null;
            }
        }
    }

    public function saved(Tache $tache): void
    {
        app(SynchroMobile::class)->toucherTache($tache);
    }

    public function deleted(Tache $tache): void
    {
        app(SynchroMobile::class)->toucherTache($tache);
    }

    public function restored(Tache $tache): void
    {
        app(SynchroMobile::class)->toucherTache($tache);
    }

    /**
     * Quand une tâche passe à "terminé", publie automatiquement un rapport
     * au nom de chaque agent IA responsable (rend le menu Rapports IA vivant).
     */
    public function updated(Tache $tache): void
    {
        if (! $tache->wasChanged('statut')) {
            return;
        }

        if ($tache->statut === 'en_cours' && $tache->sprint_id) {
            app(\App\Services\GestionProjets::class)->demarrerSiPlanifie($tache, auth()->user()); // R5
        }

        $tache->historiqueStatuts()->create([
            'acteur_id' => auth()->id(),
            'ancien' => $tache->getOriginal('statut'),
            'nouveau' => $tache->statut,
        ]);

        if ($tache->statut !== 'termine') {
            return;
        }

        $tache->loadMissing('responsables');

        foreach ($tache->responsables->where('type_compte', 'agent_ia') as $agent) {
            $titre = "Tâche terminée : {$tache->titre}";

            // Anti-doublon : un seul rapport de fin par tâche/agent
            $existe = RapportAgent::where('user_id', $agent->id)
                ->where('type', 'quotidien')
                ->where('titre', $titre)
                ->exists();

            if ($existe) {
                continue;
            }

            RapportAgent::create([
                'user_id' => $agent->id,
                'projet'  => $tache->projet && $tache->projet !== config('projets.sans_projet') ? $tache->projet : 'SGT',
                'type'    => 'quotidien',
                'titre'   => $titre,
                'contenu' => "L'agent {$agent->agent_code} a terminé la tâche « {$tache->titre} »."
                    . ($tache->projetRattache && ! $tache->projetRattache->technique ? "\nProjet : {$tache->projetRattache->libelle}." : '')
                    . "\nProgression : 100%.",
                'statut'  => 'info',
                'meta'    => ['tache_id' => $tache->id, 'agent_code' => $agent->agent_code],
            ]);
        }
    }
}
