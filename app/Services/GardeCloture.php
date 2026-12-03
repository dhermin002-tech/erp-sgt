<?php

namespace App\Services;

use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

/**
 * SEC-R10-001 (SGT #400) — barrière serveur des tâches provisoires (cas B).
 *
 * Une tâche provisoire ne peut être clôturée (« termine »), archivée, supprimée ni « dé-marquée »
 * que par un manager HUMAIN passant par un canal de décision humain :
 *  - session web (interface SGT) ou session de la PWA sur l'API (jeton transitoire Sanctum) ;
 *  - jeton de l'application mobile, dont la seule capacité est « mobile » (émis contre mot de passe).
 * Tout jeton portant une autre capacité (mcp:*, taches:*, *) est un canal d'agent : MCP local,
 * connecteur claude.ai (OAuth), Codex, curl avec le jeton manager des agents… → refus 403.
 */
class GardeCloture
{
    /** Même convention que le crochet local controle-cloture.mjs (commit 4025d3f). */
    public const MARQUEUR = '/\[PROVISOIRE-CAS-B\]|STATUT\s*:\s*PROVISOIRE/i';

    public const MESSAGE = 'Tâche provisoire (cas B) : seule une décision du manager humain, depuis l’interface web '
        . 'ou l’application mobile SGT, peut la clôturer, l’archiver, la supprimer ou lever son marquage '
        . '(rapport /controle-doyens « Validable » ou dispense écrite à l’appui).';

    public static function porteMarqueur(?string ...$textes): bool
    {
        return (bool) preg_match(self::MARQUEUR, implode(' ', array_map('strval', $textes)));
    }

    public const MESSAGE_MARQUEUR = 'Tâche déjà terminée : le marqueur [PROVISOIRE-CAS-B] ne peut y être ajouté '
        . 'que par le manager humain (interface web ou application mobile SGT).';

    public const MESSAGE_MODIFICATION = 'Modification réservée au manager : aucun responsable de cette tâche n’est un agent IA.';

    public const MESSAGE_ECRITURE = 'Écriture réservée au manager : aucun responsable de cette tâche n’est un agent IA.';

    public const MESSAGE_DERNIER_AGENT = 'Un agent IA ne peut pas retirer le dernier agent IA responsable.';

    /**
     * Décisions du manager du 03/12/2026 (CP-A3 B3, CP-A4 R1-R3) : un agent IA (tout compte agent_ia non manager,
     * comptes de service compris) n'écrit rien sur une tâche entièrement humaine — champs, statut, progression,
     * sous-tâches, commentaires, rapports, archivage, suppression.
     */
    public static function agentRestreint(?User $user): bool
    {
        return $user !== null && $user->isAgentIa() && ! $user->isManager();
    }

    /**
     * Agents IA exécutants : comptes agent_ia hors comptes de service. R2 (CP-A4) : un compte de service ne se
     * compte jamais lui-même comme « agent responsable », sinon il lève la règle en s'affectant à la tâche.
     */
    private static function agentsExecutants($requete)
    {
        return $requete->where('users.type_compte', 'agent_ia')
            ->where(fn ($q) => $q->whereNull('users.agent_code')->orWhereNotIn('users.agent_code', User::COMPTES_SERVICE_AGENTS));
    }

    public static function aUnAgentResponsable(Tache $tache): bool
    {
        return self::agentsExecutants($tache->responsables())->exists();
    }

    /** La liste d'IDs de responsables contient-elle au moins un agent IA exécutant ? */
    public static function contientAgent(array $responsables): bool
    {
        $ids = array_values(array_filter($responsables, fn ($id) => $id !== null && $id !== ''));

        return $ids !== [] && self::agentsExecutants(User::query()->whereKey($ids))->exists();
    }

    public static function verifierModification(User $user, Tache $tache, string $message = self::MESSAGE_MODIFICATION): void
    {
        abort_if(self::agentRestreint($user) && ! self::aUnAgentResponsable($tache), 403, $message);
    }

    public const MESSAGE_GESTION = 'Gestion des membres : réservée au manager humain, depuis l’interface web ou '
        . 'l’application mobile SGT (jeton « mobile » exclusif).';

    /**
     * Canal humain, sans condition de rôle : session web, session PWA (jeton transitoire) ou jeton personnel
     * dont les capacités valent EXACTEMENT ['mobile'] (contrôle T400 R2 : un jeton « * » passe ability:mobile).
     */
    public static function canalHumain(?User $user): bool
    {
        if (! $user || $user->isAgentIa()) {
            return false;
        }

        $jeton = $user->currentAccessToken();
        if ($jeton === null || $jeton instanceof TransientToken) {
            return true; // session web ou PWA (cookie de session, mot de passe saisi par l'humain)
        }
        if ($jeton instanceof PersonalAccessToken) {
            $capacites = $jeton->getAttribute('abilities');

            return is_array($capacites) && array_values(array_unique($capacites)) === ['mobile'];
        }

        return false;
    }

    /** Manager humain sur un canal de décision humain (jamais un jeton d'agent). */
    public static function canalHumainManager(?User $user): bool
    {
        return $user !== null && $user->isManager() && self::canalHumain($user);
    }

    /** Refus 403 si l'action sensible vise une tâche provisoire hors canal humain du manager. */
    public static function verifier(?User $user, bool $provisoire, string $message = self::MESSAGE): void
    {
        abort_if($provisoire && ! self::canalHumainManager($user), 403, $message);
    }

    /** Clôture demandée (statut cible « termine ») sur une tâche provisoire. */
    public static function verifierStatut(?User $user, Tache $tache, ?string $statut): void
    {
        if ($statut === 'termine' && $tache->statut !== 'termine') {
            self::verifier($user, (bool) $tache->est_provisoire);
        }
    }

    /** Levée du marquage : décision du manager humain, tracée (date, auteur, commentaire). */
    public static function lever(User $user, Tache $tache, ?string $motif = null): void
    {
        self::verifier($user, true);
        if (! $tache->est_provisoire) {
            return;
        }

        // Contrôle T400 R5 : levée et commentaire de trace ensemble, ou rien.
        DB::transaction(function () use ($user, $tache, $motif) {
            $tache->forceFill([
                'est_provisoire' => false,
                'provisoire_leve_le' => now(),
                'provisoire_leve_par' => $user->id,
            ])->save();

            $tache->commentaires()->create([
                'user_id' => $user->id,
                'contenu' => 'Marquage provisoire (cas B) levé par le manager.' . ($motif ? ' Motif : ' . $motif : ''),
            ]);
        });
    }
}
