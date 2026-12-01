<?php

namespace App\Observers;

use App\Models\Projet;
use App\Models\RapportAgent;
use App\Models\Sprint;
use App\Models\Tache;
use App\Services\GardeCloture;
use App\Services\SynchroMobile;

class TacheObserver
{
    public function saving(Tache $tache): void
    {
        $this->gardeProvisoire($tache);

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

    /**
     * SEC-R10-001 (SGT #400) — filet de dernier ressort, valable pour TOUS les chemins (API, web,
     * synchronisation mobile, chemins futurs) : marquage au marqueur [PROVISOIRE-CAS-B], puis refus
     * de clôture, d'archivage ou de levée hors canal humain du manager. Sans utilisateur authentifié
     * (console, file d'attente : accès serveur), aucune barrière n'est appliquée.
     */
    private function gardeProvisoire(Tache $tache): void
    {
        $user = auth()->check() ? auth()->user() : null;
        $marqueur = GardeCloture::porteMarqueur($tache->description, $tache->titre);
        $dejaTerminee = $tache->exists && $tache->getOriginal('statut') === 'termine';

        // R3 (contrôle T400) : marqueur ajouté sur une tâche déjà terminée (ordre inversé) → refusé hors canal humain.
        if ($user && $dejaTerminee && $marqueur && ! $tache->est_provisoire && ! $tache->provisoire_leve_le
            && ! GardeCloture::porteMarqueur($tache->getOriginal('description'), $tache->getOriginal('titre'))) {
            GardeCloture::verifier($user, true, GardeCloture::MESSAGE_MARQUEUR);
        }

        // R1 (contrôle T400) : critère d'état, pas de « marqueur déjà présent » — toute tâche ouverte qui porte le
        // marqueur est marquée, sauf si le manager a levé le marquage (provisoire_leve_le renseigné).
        if (! $tache->est_provisoire && $tache->provisoire_leve_le === null && $marqueur && ! $dejaTerminee) {
            $tache->est_provisoire = true;
        }

        if (! $user) {
            return;
        }
        $provisoire = (bool) ($tache->exists ? $tache->getOriginal('est_provisoire') : false) || (bool) $tache->est_provisoire;

        if ($tache->isDirty('statut') && $tache->statut === 'termine') {
            GardeCloture::verifier($user, $provisoire);
        }
        if ($tache->isDirty('archived_at') && $tache->archived_at !== null) {
            GardeCloture::verifier($user, $provisoire);
        }
        if ($tache->exists && $tache->isDirty('est_provisoire') && ! $tache->est_provisoire) {
            GardeCloture::verifier($user, true);
        }
    }

    public function deleting(Tache $tache): void
    {
        if (auth()->check()) {
            GardeCloture::verifier(auth()->user(), (bool) $tache->est_provisoire);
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
