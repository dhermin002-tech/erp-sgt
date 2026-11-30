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

        $demande = array_key_exists('projet_id', $entree) || array_key_exists('projet', $entree)
            ? $this->projetDemande($entree, $user) : null;
        if ((array_key_exists('projet_id', $entree) || array_key_exists('projet', $entree)) && ! $demande) {
            $this->refuserProjet($user, $entree['projet'] ?? null);
        }
        if ($demande && $demande->id !== $tache->projet_id) {
            if (! $user->isManager()) {
                abort(403, 'Seul le manager peut changer le projet d’une tâche.');
            }
            $projet = $demande;
            $changement['projet_id'] = $projet->id;
            $changement['sprint_id'] = null;
            $changement['reajustement_id'] = null;
        }

        if (array_key_exists('sprint_id', $entree)) {
            $changement['sprint_id'] = $this->sprint($projet, $entree['sprint_id'])?->id;
        }
        if (array_key_exists('reajustement_id', $entree)) {
            $changement['reajustement_id'] = $this->reajustement($projet, $entree['reajustement_id'])?->id;
        }

        return $changement;
    }

    /** Projets dans lesquels l'utilisateur peut créer une tâche (listes déroulantes, codes_valides). */
    public function projetsOuvertsPour(User $user)
    {
        return Projet::reels()->visiblesPar($user)->whereNotIn('statut', $user->isManager() ? [] : config('projets.statuts_fermes'))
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
        if (! $sprint || $sprint->estClos()) {
            throw ValidationException::withMessages(['sprint_id' => 'Ce sprint n’appartient pas au projet ou est déjà validé.']);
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
