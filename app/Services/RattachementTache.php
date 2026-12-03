<?php

namespace App\Services;

use App\Models\Projet;
use App\Models\Reajustement;
use App\Models\Sprint;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

// PROJETS-001 (SGT #394) — règles R1 à R4, R8 et R9 appliquées à toute création ou
// modification de tâche (web, API, MCP, mobile). Revue sécurité S1/E1/E3.
class RattachementTache
{
    /**
     * Rattachement d'une nouvelle tâche.
     * @param array $entree projet_id | projet (saisie libre, compatibilité MCP) | sprint_id | reajustement_id | titre
     * @return array{projet_id:int, sprint_id:?int, reajustement_id:?int, a_reclasser:bool}
     */
    public function pourCreation(User $user, array $entree, bool $clientMobileAncien = false): array
    {
        // G2 C1 : un projet où l'on ne peut pas créer est traité exactement comme un projet inconnu.
        $projet = $this->projetDemande($entree, $user);
        $aReclasser = false;

        if (! $projet) {
            // Compatibilité APK déjà installées (revue le-doyen-kt) : seule exception à R1.
            if ($clientMobileAncien) {
                $projet = Projet::sansProjet();
                $aReclasser = true;
            } else {
                $this->refuserProjet($user, $entree['projet'] ?? null);
            }
        }

        if (! $aReclasser) {
            if (! $projet->accepteNouvellesTaches($user)) {
                throw ValidationException::withMessages(['projet_id' => "Le projet {$projet->libelle} est {$projet->libelleStatut()} : il n’accepte plus de nouvelle tâche."]);
            }
        }

        return [
            'projet_id' => $projet->id,
            'sprint_id' => $this->sprint($projet, $entree['sprint_id'] ?? null)?->id,
            'reajustement_id' => $this->reajustement($projet, $entree['reajustement_id'] ?? null)?->id,
            'a_reclasser' => $aReclasser,
        ];
    }

    /**
     * Modification : changer de projet = manager seul (R8) ; sprint et réajustement du même projet.
     * Ne renvoie que les clés à modifier.
     */
    public function pourModification(User $user, Tache $tache, array $entree): array
    {
        $changement = [];
        $projet = $tache->projetRattache;

        // AUD-004 : renvoyer le projet déjà en place (formulaire, y compris « Sans projet ») ne change rien.
        if (array_key_exists('projet_id', $entree) && (int) $entree['projet_id'] === (int) $tache->projet_id) {
            unset($entree['projet_id']);
        }
        if (array_key_exists('projet', $entree) && $projet && strcasecmp(trim((string) $entree['projet']), $projet->code) === 0) {
            unset($entree['projet']);
        }

        $demande = array_key_exists('projet_id', $entree) || array_key_exists('projet', $entree)
            ? $this->projetDemande($entree, $user) : null;
        if ((array_key_exists('projet_id', $entree) || array_key_exists('projet', $entree)) && ! $demande) {
            $this->refuserProjet($user, $entree['projet'] ?? null);
        }
        if ($demande && $demande->id !== $tache->projet_id) {
            if (! $user->isManager()) {
                abort(403, 'Seul le manager peut changer le projet d’une tâche.');
            }
            // AUD-003 (exigence G1 E1.1) : décision humaine seulement — session web ou application mobile,
            // jamais un jeton d'assistant IA (MCP), même celui du manager.
            if (! self::canalHumain($user)) {
                abort(403, 'Changer le projet d’une tâche se fait sur le web ou l’application mobile, pas par un assistant IA.');
            }
            $projet = $demande;
            $changement['projet_id'] = $projet->id;
            $changement['sprint_id'] = null;
            $changement['reajustement_id'] = null;
        }

        // AUD-002 : une tâche d'un sprint validé n'en sort plus ; renvoyer le même sprint ne change rien.
        if (array_key_exists('sprint_id', $entree) && (int) $entree['sprint_id'] !== (int) $tache->sprint_id
            && ! array_key_exists('projet_id', $changement)) {
            if ($tache->sprint && $tache->sprint->estClos()) {
                throw ValidationException::withMessages(['sprint_id' => "Le sprint S{$tache->sprint->numero} est validé : cette tâche ne peut plus en sortir."]);
            }
            $changement['sprint_id'] = $this->sprint($projet, $entree['sprint_id'])?->id;
        }
        if (array_key_exists('reajustement_id', $entree) && (int) $entree['reajustement_id'] !== (int) $tache->reajustement_id) {
            $changement['reajustement_id'] = $this->reajustement($projet, $entree['reajustement_id'])?->id;
        }

        return $changement;
    }

    /** Session web (aucun jeton) ou jeton de l'application mobile ; un jeton MCP seul n'est pas un canal humain. */
    public static function canalHumain(User $user): bool
    {
        $jeton = $user->currentAccessToken();

        return ! $jeton || ! method_exists($jeton, 'getKey') || $jeton->can('mobile');
    }

    /** Journalise les changements de projet et de sprint d'une tâche (AUD-002). */
    public function journaliser(User $user, Tache $tache, array $avant): void
    {
        $tache->refresh();
        $gestion = app(GestionProjets::class);
        if ($avant['projet_id'] !== $tache->projet_id) {
            $gestion->journal($tache->projetRattache, 'tache', $tache->id, 'tache_deplacee', $user, null,
                ['projet' => $avant['projet']], ['projet' => $tache->projet]);
        } elseif ($avant['sprint_id'] !== $tache->sprint_id) {
            $gestion->journal($tache->projetRattache, 'tache', $tache->id, 'tache_sprint_change', $user, null,
                ['sprint_id' => $avant['sprint_id']], ['sprint_id' => $tache->sprint_id]);
        }
    }

    /** Projets dans lesquels l'utilisateur peut créer une tâche (listes déroulantes, codes_valides). */
    public function projetsOuvertsPour(User $user)
    {
        return Projet::reels()->visiblesPar($user)->whereNotIn('statut', $user->voitToutesLesTaches() ? [] : config('projets.statuts_fermes'))
            ->where('statut', '!=', 'clos')->orderBy('libelle')->get(['id', 'code', 'libelle', 'statut']);
    }

    private function peutCreerDans(User $user, Projet $projet): bool
    {
        // Les comptes agents IA travaillent pour le manager sur tous les projets réels ; ils ne décident rien.
        return ! $projet->technique && ($user->isAgentIa() || $projet->estMembre($user));
    }

    /** Projet demandé, seulement s'il est ouvert à l'utilisateur ; sinon null, comme un projet inconnu (G2 C1). */
    private function projetDemande(array $entree, User $user): ?Projet
    {
        $projet = null;
        if (! empty($entree['projet_id'])) {
            $projet = Projet::reels()->whereKey((int) $entree['projet_id'])->first();
        } elseif (isset($entree['projet']) && trim((string) $entree['projet']) !== '') {
            $projet = Projet::trouver($entree['projet']);
        } elseif (! empty($entree['titre'])) {
            // Compatibilité MCP : préfixe du titre (« [SGT] … », « CCPE — … »).
            $projet = Projet::trouver(Projet::libelleDe(null, $entree['titre']));
        }

        return $projet && $this->peutCreerDans($user, $projet) ? $projet : null;
    }

    private function sprint(?Projet $projet, $sprintId): ?Sprint
    {
        if (empty($sprintId)) {
            return null;
        }
        $sprint = Sprint::whereKey((int) $sprintId)->where('projet_id', $projet?->id)->first();
        if (! $sprint || $sprint->estClos() || $sprint->estPropose()) {
            throw ValidationException::withMessages(['sprint_id' => 'Ce sprint n’appartient pas au projet, est déjà validé ou attend l’accord du manager.']);
        }

        return $sprint;
    }

    private function reajustement(?Projet $projet, $rajId): ?Reajustement
    {
        if (empty($rajId)) {
            return null;
        }
        $raj = Reajustement::whereKey((int) $rajId)->where('projet_id', $projet?->id)->first();
        if (! $raj || ! $raj->estAccepte()) {
            throw ValidationException::withMessages(['reajustement_id' => 'Le réajustement doit être accepté par le manager et appartenir au projet.']);
        }

        return $raj;
    }

    private function refuserProjet(User $user, $saisie): never
    {
        $libelle = trim((string) $saisie);
        $message = $libelle === ''
            ? 'Le projet est obligatoire : choisissez un projet existant.'
            : "Projet « {$libelle} » inconnu ou non accessible : choisissez un projet existant.";
        if (! request()->expectsJson()) {
            throw ValidationException::withMessages(['projet_id' => $message]);
        }
        $codes = $this->projetsOuvertsPour($user)->pluck('code');

        throw new HttpResponseException(response()->json([
            'message' => $message,
            'errors' => ['projet' => ['Projet obligatoire, choisi parmi les codes valides.']],
            'codes_valides' => $codes,
        ], 422));
    }
}
