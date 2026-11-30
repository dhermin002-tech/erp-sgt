<?php

namespace App\Services;

use App\Models\NoteProjet;
use App\Models\PointAttention;
use App\Models\Projet;
use App\Models\ProjetEvenement;
use App\Models\ProjetInstantane;
use App\Models\Reajustement;
use App\Models\RevueDoyen;
use App\Models\Sprint;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

// PROJETS-001 (SGT #394) — toutes les décisions sur les projets, sprints et réajustements.
// Chaque décision est faite dans une transaction et journalisée (R7, revue sécurité E7).
// Les droits (manager seul pour décider) sont contrôlés par les Policies en amont.
class GestionProjets
{
    // ── Projet ──────────────────────────────────────────────────────────────

    public function creerProjet(array $donnees, User $auteur): Projet
    {
        return DB::transaction(function () use ($donnees, $auteur) {
            $projet = new Projet($donnees);
            $projet->statut = $donnees['statut'] ?? 'cadrage';
            $projet->actif = $projet->statut !== 'clos';
            $projet->save();
            $this->journal($projet, 'projet', $projet->id, 'projet_cree', $auteur, null, null, $projet->only(['code', 'libelle', 'statut']));

            return $projet;
        });
    }

    public function modifierProjet(Projet $projet, array $donnees, User $auteur): Projet
    {
        return DB::transaction(function () use ($projet, $donnees, $auteur) {
            $avant = $projet->only(array_keys($donnees));
            $projet->fill($donnees)->save();
            $this->journal($projet, 'projet', $projet->id, 'projet_modifie', $auteur, null, $avant, $projet->only(array_keys($donnees)));

            return $projet;
        });
    }

    /** R10 : un projet ne passe pas à « clos » tant qu'il porte des tâches non terminées. */
    public function changerStatutProjet(Projet $projet, string $statut, User $auteur, ?string $motif = null): Projet
    {
        if ($statut === 'clos' && $projet->taches()->actives()->exists()) {
            throw ValidationException::withMessages(['statut' => 'Ce projet a encore des tâches non terminées : clôture impossible.']);
        }

        return DB::transaction(function () use ($projet, $statut, $auteur, $motif) {
            $avant = $projet->statut;
            $projet->statut = $statut;
            if ($statut === 'livre' && ! $projet->date_livraison) {
                $projet->date_livraison = today();
            }
            $projet->save();
            $this->journal($projet, 'projet', $projet->id, 'projet_statut', $auteur, $motif, ['statut' => $avant], ['statut' => $statut]);

            return $projet;
        });
    }

    /**
     * R11 : fusion d'un doublon dans le projet retenu. Les tâches, revues, points et notes
     * passent au projet retenu ; le doublon devient un alias, puis est archivé (soft delete).
     */
    public function fusionner(Projet $source, Projet $cible, User $auteur, string $motif): Projet
    {
        if ($source->is($cible) || $source->technique || $cible->technique) {
            throw ValidationException::withMessages(['cible' => 'Fusion impossible entre ces deux projets.']);
        }
        if ($source->sprints()->withTrashed()->exists() || $source->reajustements()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['cible' => 'Le projet à fusionner a déjà des sprints ou des réajustements : reclassez ses tâches à la main.']);
        }

        return DB::transaction(function () use ($source, $cible, $auteur, $motif) {
            $nb = Tache::withTrashed()->where('projet_id', $source->id)->count();
            // Requête directe : updated_at conservé ; versions mobiles augmentées ensuite.
            Tache::withTrashed()->where('projet_id', $source->id)
                ->update(['projet_id' => $cible->id, 'projet' => $cible->code, 'sprint_id' => null]);
            foreach ([RevueDoyen::class, PointAttention::class, NoteProjet::class] as $modele) {
                $modele::withTrashed()->where('projet_id', $source->id)->update(['projet_id' => $cible->id]);
            }
            ProjetInstantane::where('projet_id', $source->id)->delete(); // recalculés au rapport du soir
            DB::table('projets_evenements')->where('projet_id', $source->id)->update(['projet_id' => $cible->id]);

            foreach (array_merge([$source->code, $source->libelle], $source->alias ?? []) as $alias) {
                $cible->ajouterAlias($alias);
            }
            $source->statut = 'clos';
            $source->save();
            $source->delete();

            $this->journal($cible, 'projet', $cible->id, 'projet_fusionne', $auteur, $motif,
                ['source' => $source->code, 'libelle' => $source->libelle], ['cible' => $cible->code, 'taches' => $nb]);
            app(SynchroMobile::class)->toucherProjet($cible);

            return $cible;
        });
    }

    // ── Sprints ─────────────────────────────────────────────────────────────

    /**
     * AUD-005 (décision du manager du 30/11) : le project-agent PROPOSE le plan de conception ;
     * les sprints restent « proposés » jusqu'à l'accord du manager sur le web.
     */
    public function proposerPlan(Projet $projet, array $sprints, User $auteur): array
    {
        if ($projet->technique || $projet->statut === 'clos') {
            throw ValidationException::withMessages(['sprints' => 'Ce projet n’accepte pas de plan.']);
        }

        return DB::transaction(fn () => array_map(fn (array $s) => $this->creerSprint($projet, $s, $auteur, null, 'propose'), $sprints));
    }

    public function accepterSprintPropose(Sprint $sprint, User $auteur): Sprint
    {
        return DB::transaction(function () use ($sprint, $auteur) {
            $sprint = Sprint::whereKey($sprint->id)->lockForUpdate()->firstOrFail();
            if (! $sprint->estPropose()) {
                throw new ConflictHttpException('Ce sprint n’est plus à l’état proposé.');
            }
            $sprint->statut = 'planifie';
            $sprint->save();
            $this->journal($sprint->projet, 'sprint', $sprint->id, 'sprint_accepte', $auteur, null, ['statut' => 'propose'], ['statut' => 'planifie']);

            return $sprint;
        });
    }

    public function ecarterSprintPropose(Sprint $sprint, User $auteur, ?string $motif): void
    {
        DB::transaction(function () use ($sprint, $auteur, $motif) {
            $sprint = Sprint::whereKey($sprint->id)->lockForUpdate()->firstOrFail();
            if (! $sprint->estPropose()) {
                throw new ConflictHttpException('Ce sprint n’est plus à l’état proposé.');
            }
            $this->journal($sprint->projet, 'sprint', $sprint->id, 'sprint_ecarte', $auteur, $motif, ['statut' => 'propose'], null);
            $sprint->delete(); // numéro jamais réutilisé (withTrashed)
        });
    }

    public function creerSprint(Projet $projet, array $donnees, User $auteur, ?Reajustement $reajustement = null, string $statut = 'planifie'): Sprint
    {
        if ($projet->technique) {
            throw ValidationException::withMessages(['titre' => 'Aucun sprint sur « Sans projet ».']);
        }

        return $this->avecNumero(function () use ($projet, $donnees, $auteur, $reajustement, $statut) {
            $sprint = new Sprint($donnees);
            $sprint->projet_id = $projet->id;
            $sprint->numero = $projet->prochainNumero(Sprint::class);
            $sprint->origine = $reajustement ? 'reajustement' : 'conception';
            $sprint->reajustement_id = $reajustement?->id;
            $sprint->statut = $statut;
            $sprint->save();
            $this->journal($projet, 'sprint', $sprint->id, $statut === 'propose' ? 'sprint_propose' : 'sprint_cree', $auteur, null, null,
                ['numero' => $sprint->numero, 'titre' => $sprint->titre, 'origine' => $sprint->origine]);

            return $sprint;
        });
    }

    public function modifierSprint(Sprint $sprint, array $donnees, User $auteur): Sprint
    {
        if ($sprint->estClos()) {
            throw ValidationException::withMessages(['titre' => 'Un sprint validé ne se modifie plus.']);
        }

        return DB::transaction(function () use ($sprint, $donnees, $auteur) {
            $avant = $sprint->only(array_keys($donnees));
            $sprint->fill($donnees)->save();
            $this->journal($sprint->projet, 'sprint', $sprint->id, 'sprint_modifie', $auteur, null, $avant, $sprint->only(array_keys($donnees)));

            return $sprint;
        });
    }

    public function changerStatutSprint(Sprint $sprint, string $statut, User $auteur, ?string $motif = null): Sprint
    {
        if ($statut === 'valide') {
            throw ValidationException::withMessages(['statut' => 'La validation d’un sprint passe par son évaluation.']);
        }
        if ($sprint->estClos()) {
            throw new ConflictHttpException('Ce sprint est déjà validé.');
        }
        if ($sprint->estPropose()) {
            throw ValidationException::withMessages(['statut' => 'Acceptez d’abord ce sprint proposé.']);
        }

        return DB::transaction(function () use ($sprint, $statut, $auteur, $motif) {
            $avant = $sprint->statut;
            $sprint->statut = $statut;
            if ($statut === 'en_cours' && ! $sprint->date_debut_reelle) {
                $sprint->date_debut_reelle = today();
            }
            $sprint->save();
            $this->journal($sprint->projet, 'sprint', $sprint->id, 'sprint_statut', $auteur, $motif, ['statut' => $avant], ['statut' => $statut]);

            return $sprint;
        });
    }

    /** R5 : la première tâche lancée démarre son sprint planifié (traçage, aucun blocage). */
    public function demarrerSiPlanifie(Tache $tache, ?User $auteur): void
    {
        $sprint = $tache->sprint;
        if (! $sprint || $sprint->statut !== 'planifie') {
            return;
        }
        $sprint->statut = 'en_cours';
        $sprint->date_debut_reelle ??= today();
        $sprint->save();
        $this->journal($sprint->projet, 'sprint', $sprint->id, 'sprint_demarre', $auteur, "Tâche #{$tache->id} lancée", ['statut' => 'planifie'], ['statut' => 'en_cours']);
    }

    /** Tâches qui empêchent la validation d'un sprint (R6). */
    public function bloquantsValidation(Sprint $sprint): array
    {
        $taches = $sprint->taches()->get(['id', 'titre', 'statut', 'archived_at']);
        // AUD-001 : une tâche archivée sans être terminée bloque toujours la validation.
        $ouvertes = $taches->filter(fn ($t) => $t->statut !== 'termine');

        return [
            'non_terminees' => $ouvertes->where('statut', '!=', 'en_arret')->values(),
            'en_arret'      => $ouvertes->where('statut', 'en_arret')->values(),
            'vide'          => $taches->isEmpty(),
        ];
    }

    /**
     * R6 : évaluation + validation d'un sprint. L'évaluation est une revue liée au sprint (une seule source).
     * Sans forçage, toutes les tâches doivent être terminées. Forçage = manager, motif obligatoire, journalisé.
     */
    public function evaluerEtValider(Sprint $sprint, array $evaluation, User $auteur, bool $valider, bool $forcer = false, ?string $motif = null): Sprint
    {
        if ($sprint->estClos()) {
            throw new ConflictHttpException('Ce sprint est déjà validé.');
        }
        $b = $this->bloquantsValidation($sprint);
        $bloque = $b['non_terminees']->isNotEmpty() || $b['en_arret']->isNotEmpty();
        if ($valider && $bloque && ! $forcer) {
            throw ValidationException::withMessages(['valider' => 'Des tâches du sprint ne sont pas terminées : terminez-les, reportez-les par un réajustement ou forcez la validation avec un motif.']);
        }
        if ($valider && $forcer && trim((string) $motif) === '') {
            throw ValidationException::withMessages(['motif' => 'Le motif est obligatoire pour forcer la validation.']);
        }

        return DB::transaction(function () use ($sprint, $evaluation, $auteur, $valider, $forcer, $bloque, $motif) {
            $sprint = Sprint::whereKey($sprint->id)->lockForUpdate()->firstOrFail();
            if ($sprint->estClos()) {
                throw new ConflictHttpException('Ce sprint est déjà validé.');
            }
            RevueDoyen::create([
                'projet_id' => $sprint->projet_id, 'sprint_id' => $sprint->id, 'auteur_id' => $auteur->id,
                'doyen_code' => $evaluation['evaluateur'] ?? 'manager', 'domaine' => $evaluation['domaine'] ?? 'qa',
                'verdict' => $evaluation['verdict'], 'score' => $evaluation['score'] ?? null,
                'contenu' => $evaluation['commentaire'] ?? null, 'revue_le' => now(),
            ]);
            $this->journal($sprint->projet, 'sprint', $sprint->id, 'sprint_evalue', $auteur, null, null,
                ['score' => $evaluation['score'] ?? null, 'verdict' => $evaluation['verdict']]);

            if ($valider) {
                $avant = $sprint->statut;
                $sprint->statut = 'valide';
                $sprint->valide_par = $auteur->id;
                $sprint->valide_le = now();
                $sprint->validation_forcee = $forcer && $bloque;
                $sprint->date_fin_reelle ??= today();
                $sprint->save();
                $this->journal($sprint->projet, 'sprint', $sprint->id, $sprint->validation_forcee ? 'sprint_valide_force' : 'sprint_valide',
                    $auteur, $motif, ['statut' => $avant], ['statut' => 'valide']);
            } elseif ($sprint->statut === 'en_cours') {
                $sprint->statut = 'en_revue';
                $sprint->save();
            }

            return $sprint;
        });
    }

    // ── Réajustements ───────────────────────────────────────────────────────

    public function proposerReajustement(Projet $projet, array $donnees, User $auteur): Reajustement
    {
        if ($projet->technique) {
            throw ValidationException::withMessages(['titre' => 'Aucun réajustement sur « Sans projet ».']);
        }

        return $this->avecNumero(function () use ($projet, $donnees, $auteur) {
            $raj = new Reajustement($donnees);
            $raj->projet_id = $projet->id;
            $raj->numero = $projet->prochainNumero(Reajustement::class);
            $raj->reference = sprintf('RAJ-%s-%03d', $projet->code, $raj->numero);
            $raj->statut = 'propose';
            $raj->propose_par = $auteur->id;
            $raj->save();
            $this->journal($projet, 'reajustement', $raj->id, 'reajustement_propose', $auteur, $raj->motif, null,
                ['reference' => $raj->reference, 'type' => $raj->type, 'titre' => $raj->titre]);
            // AUD-006 : le manager est réellement informé (cloche web + rafraîchissement mobile).
            User::where('role', 'manager')->where('type_compte', 'humain')->whereKeyNot($auteur->id)->get()
                ->each(fn (User $m) => $m->notify(new \App\Notifications\ReajustementProposeNotification($raj, $auteur)));

            return $raj;
        });
    }

    /**
     * Décision du manager, unique (409 sur une seconde tentative). Refus : motif obligatoire.
     * Accepté avec « nouveau sprint » : un sprint d'origine réajustement est planifié.
     */
    public function deciderReajustement(Reajustement $raj, string $decision, User $auteur, ?string $motif = null, ?array $nouveauSprint = null): Reajustement
    {
        if (! in_array($decision, ['accepte', 'refuse'], true)) {
            throw ValidationException::withMessages(['decision' => 'Décision inconnue.']);
        }
        if ($decision === 'refuse' && trim((string) $motif) === '') {
            throw ValidationException::withMessages(['motif_decision' => 'Le motif du refus est obligatoire.']);
        }

        return DB::transaction(function () use ($raj, $decision, $auteur, $motif, $nouveauSprint) {
            $raj = Reajustement::whereKey($raj->id)->lockForUpdate()->firstOrFail();
            if ($raj->statut !== 'propose') {
                throw new ConflictHttpException('Ce réajustement a déjà été décidé.');
            }
            $raj->statut = $decision;
            $raj->decide_par = $auteur->id;
            $raj->decide_le = now();
            $raj->motif_decision = $motif;
            $raj->save();
            $this->journal($raj->projet, 'reajustement', $raj->id, 'reajustement_' . $decision, $auteur, $motif,
                ['statut' => 'propose'], ['statut' => $decision]);

            if ($decision === 'accepte' && $nouveauSprint) {
                $sprint = $this->creerSprint($raj->projet, $nouveauSprint, $auteur, $raj);
                $raj->sprint_id = $sprint->id;
                $raj->save();
            }

            return $raj;
        });
    }

    public function marquerIntegre(Reajustement $raj, User $auteur): Reajustement
    {
        if ($raj->statut !== 'accepte') {
            throw new ConflictHttpException('Seul un réajustement accepté peut être marqué intégré.');
        }

        return DB::transaction(function () use ($raj, $auteur) {
            $raj = Reajustement::whereKey($raj->id)->lockForUpdate()->firstOrFail();
            if ($raj->statut !== 'accepte') {
                throw new ConflictHttpException('Seul un réajustement accepté peut être marqué intégré.');
            }
            $raj->statut = 'integre';
            $raj->save();
            $this->journal($raj->projet, 'reajustement', $raj->id, 'reajustement_integre', $auteur, null, ['statut' => 'accepte'], ['statut' => 'integre']);

            return $raj;
        });
    }

    // ── Rattachement des tâches ─────────────────────────────────────────────

    /** R8 : changement de projet (manager), en masse ≤ 200, une ligne de journal par tâche (E3). */
    public function rattacher(array $tacheIds, Projet $projet, ?Sprint $sprint, User $auteur, ?string $motif = null): int
    {
        if (count($tacheIds) > 200) {
            throw ValidationException::withMessages(['taches' => '200 tâches au plus par opération.']);
        }
        if ($projet->technique) {
            throw ValidationException::withMessages(['projet_id' => 'Choisissez un vrai projet.']);
        }
        if ($sprint && ($sprint->projet_id !== $projet->id || $sprint->estClos() || $sprint->estPropose())) {
            throw ValidationException::withMessages(['sprint_id' => 'Ce sprint n’appartient pas au projet ou est déjà validé.']);
        }

        return DB::transaction(function () use ($tacheIds, $projet, $sprint, $auteur, $motif) {
            $n = 0;
            foreach (Tache::whereIn('id', $tacheIds)->get() as $tache) {
                $avant = ['projet' => $tache->projet, 'sprint_id' => $tache->sprint_id];
                if ((int) $tache->projet_id !== $projet->id) {
                    $tache->reajustement_id = null; // AUD-008 : un réajustement d'un autre projet ne suit pas (R4)
                }
                $tache->projet_id = $projet->id;
                $tache->sprint_id = $sprint?->id;
                $tache->save();
                $this->journal($projet, 'tache', $tache->id, $avant['projet'] === $projet->code ? 'tache_rattachee' : 'tache_deplacee',
                    $auteur, $motif, $avant, ['projet' => $projet->code, 'sprint_id' => $sprint?->id]);
                $n++;
            }

            return $n;
        });
    }

    // ── Outils ──────────────────────────────────────────────────────────────

    public function journal(Projet $projet, string $objetType, int $objetId, string $action, ?User $auteur,
        ?string $motif = null, ?array $avant = null, ?array $apres = null): ProjetEvenement
    {
        $requete = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        $jeton = $auteur?->currentAccessToken();

        return ProjetEvenement::create([
            'projet_id' => $projet->id, 'objet_type' => $objetType, 'objet_id' => $objetId, 'action' => $action,
            'auteur_id' => $auteur?->id, 'motif' => $motif, 'avant' => $avant, 'apres' => $apres,
            'canal' => $requete === null ? 'console' : ($jeton && method_exists($jeton, 'getKey')
                ? ($jeton->can('mobile') ? 'mobile' : 'mcp') : 'web'),
            'jeton_id' => $jeton && method_exists($jeton, 'getKey') ? $jeton->getKey() : null,
            'ip' => $requete?->ip(),
        ]);
    }

    /** Numérotation sous verrou (B5) avec un nouvel essai en cas de collision sur l'index unique. */
    private function avecNumero(callable $creation)
    {
        for ($essai = 1; ; $essai++) {
            try {
                return DB::transaction($creation);
            } catch (QueryException $e) {
                if ($essai >= 2 || ($e->errorInfo[0] ?? null) !== '23000') {
                    throw $e;
                }
            }
        }
    }
}
