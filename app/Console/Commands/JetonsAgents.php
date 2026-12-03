<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class JetonsAgents extends Command
{
    protected $signature = 'sgt:jetons-agents {--dry-run} {--creer} {--expires=90 : durée de validité en jours}';

    protected $description = 'Inventorier ou émettre les jetons des comptes de service SGT';

    private const CAPACITES = ['mcp:read', 'mcp:write'];

    private const ATTRIBUTS = [
        'claude-compte1' => ['nom' => 'Claude compte 1', 'agent_couleur' => '#003366'],
        'claude-compte2' => ['nom' => 'Claude compte 2', 'agent_couleur' => '#0E7490'],
        'codex' => ['nom' => 'Codex'],
    ];

    public function handle(): int
    {
        if ($this->option('dry-run') === $this->option('creer')) {
            $this->error('Choisissez exactement une option entre --dry-run et --creer.');

            return self::FAILURE;
        }

        $jours = filter_var($this->option('expires'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 365],
        ]);
        if ($jours === false) {
            $this->error('La durée doit être un entier entre 1 et 365 jours.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $comptes = $this->comptesCibles(false);
            foreach ($comptes as $code => $compte) {
                if ($compte === null) {
                    $this->line("$code : à créer, rôle agent, type agent_ia, capacités mcp:read, mcp:write.");

                    continue;
                }
                $this->line("$code : existe, rôle {$compte->role}, type {$compte->type_compte}, capacités prévues mcp:read, mcp:write.");
                foreach ($compte->tokens()->where(fn ($requete) => $requete->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->get(['id', 'name', 'abilities', 'expires_at']) as $jeton) {
                    $expiration = $jeton->expires_at?->format('d/m/Y') ?? 'sans expiration';
                    $this->line("  #{$jeton->id} {$jeton->name} : ".implode(', ', $jeton->abilities)." · $expiration");
                }
            }

            return count($comptes) === count(self::ATTRIBUTS) ? self::SUCCESS : self::FAILURE;
        }

        $jetons = DB::transaction(function () use ($jours): ?array {
            $comptes = $this->comptesCibles(true);
            if (count($comptes) !== count(self::ATTRIBUTS)) {
                return null;
            }

            $jetons = [];
            $maintenant = now();
            foreach (self::ATTRIBUTS as $code => $attributs) {
                $compte = $comptes[$code] ?? User::create($attributs + [
                    'username' => "agent.$code",
                    'prenom' => '',
                    'role' => 'agent',
                    'type_compte' => 'agent_ia',
                    'agent_code' => $code,
                    'password' => Hash::make(bin2hex(random_bytes(32))),
                ]);
                $jour = $maintenant->format('Ymd');
                $jetons[$code] = $compte->createToken("sgt-agent-$code-$jour", self::CAPACITES, $maintenant->copy()->addDays($jours));
            }

            return $jetons;
        });

        if ($jetons === null) {
            return self::FAILURE;
        }

        // Trace d'audit sans aucun secret : codes des comptes et identifiants des jetons seulement.
        Log::info('sgt:jetons-agents', [
            'comptes' => array_keys($jetons),
            'jetons_ids' => array_map(fn ($jeton) => $jeton->accessToken->id, $jetons),
            'capacites' => self::CAPACITES,
            'emis_le' => now()->toIso8601String(),
        ]);

        foreach ($jetons as $code => $jeton) {
            $variable = $code === 'codex' ? 'TOKEN_CODEX_SGT' : 'SGT_API_TOKEN / KAYTECH_SGT_TOKEN';
            $this->line("$code ($variable) : {$jeton->plainTextToken}");
            $this->line('Copiez-le maintenant : il ne sera plus jamais affiché.');
        }

        return self::SUCCESS;
    }

    /** Résout toutes les cibles avant la première création. */
    private function comptesCibles(bool $verrouiller): array
    {
        $comptes = [];
        foreach (User::COMPTES_SERVICE_AGENTS as $code) {
            $correspondances = User::withTrashed()
                ->where(fn ($requete) => $requete->where('agent_code', $code)->orWhere('username', "agent.$code"))
                ->when($verrouiller, fn ($requete) => $requete->lockForUpdate())
                ->get();
            $compte = $correspondances->first();
            if ($compte && ($correspondances->count() !== 1 || $compte->trashed() || $compte->agent_code !== $code
                || $compte->username !== "agent.$code" || ! $compte->isAgentIa() || $compte->role !== 'agent')) {
                $this->error("$code : BLOQUANT, compte cible ou identifiant incompatible.");

                continue;
            }

            $comptes[$code] = $compte;
        }

        return $comptes;
    }
}
