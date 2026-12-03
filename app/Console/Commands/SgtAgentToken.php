<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

class SgtAgentToken extends Command
{
    protected $signature   = 'sgt:agent-token
                                {--agent= : Code de l\'agent (ex: dev-agent, qa-agent)}
                                {--expires=90 : Durée de validité en jours (défaut: 90)}
                                {--list : Lister les tokens actifs des agents}
                                {--revoke= : Révoquer un token par son ID}';

    protected $description = 'Générer, lister ou révoquer les tokens Sanctum des agents IA';

    /** Nom des jetons émis par ApiTokenController hors application mobile (jeton manager des agents). */
    private const NOM_JETON_MCP = 'mcp-sgt';

    /** Scopes accordés par agent_code */
    private array $scopesParAgent = [
        'codex' => ['taches:create', 'taches:update', 'taches:read', 'rapports:create', 'sessions:manage', 'mcp:read', 'mcp:write'],
        'dev-agent'      => ['taches:create', 'taches:update', 'taches:read', 'rapports:create', 'sessions:manage'],
        'qa-agent'       => ['taches:update', 'taches:read', 'rapports:create', 'sessions:manage'],
        'project-agent'  => ['taches:create', 'taches:update', 'taches:read', 'rapports:create', 'sessions:manage'],
        'design-ui-agent'=> ['taches:create', 'taches:update', 'taches:read', 'rapports:create', 'sessions:manage'],
        'audit-agent'    => ['taches:read', 'rapports:create', 'sessions:manage'],
        'expert-kt'      => ['taches:create', 'taches:update', 'taches:read', 'rapports:create', 'sessions:manage'],
        'le-doyen-kt'    => ['taches:create', 'taches:update', 'taches:read', 'rapports:create', 'sessions:manage'],
    ];

    public function handle(): int
    {
        if ($this->option('list')) {
            return $this->listerTokens();
        }

        if ($revokeId = $this->option('revoke')) {
            return $this->revoquerToken((int) $revokeId);
        }

        return $this->genererToken();
    }

    private function genererToken(): int
    {
        $agentCode = $this->option('agent');
        $expires   = (int) $this->option('expires');

        if (! $agentCode) {
            $this->error('--agent requis. Exemple : php artisan sgt:agent-token --agent=dev-agent');
            return 1;
        }

        $agent = User::where('agent_code', $agentCode)
            ->where('type_compte', 'agent_ia')
            ->first();

        if (! $agent) {
            $this->error("Agent introuvable : {$agentCode}");
            $this->line('Agents disponibles : ' . implode(', ', array_keys($this->scopesParAgent)));
            return 1;
        }

        $scopes     = $this->scopesParAgent[$agentCode] ?? ['taches:read'];
        $expiresAt  = Carbon::now()->addDays($expires);
        $tokenName  = "sgt_{$agentCode}_" . now()->format('Ymd');

        $token = $agent->createToken($tokenName, $scopes, $expiresAt);

        $this->newLine();
        $this->line('<fg=green;options=bold>✅ Token généré — COPIER MAINTENANT (affiché une seule fois)</>');
        $this->newLine();
        $this->line("  Agent    : <fg=cyan>{$agent->nom_complet}</> ({$agentCode})");
        $this->line("  Scopes   : <fg=yellow>" . implode(', ', $scopes) . "</>");
        $this->line("  Expire   : <fg=yellow>{$expiresAt->format('d/m/Y')}</> ({$expires} jours)");
        $this->newLine();
        $this->line("  TOKEN    : <fg=white;options=bold>{$token->plainTextToken}</>");
        $this->newLine();
        $this->line('  → Stocker dans .env local : SGT_TOKEN_' . strtoupper(str_replace(['-', '.'], '_', $agentCode)) . '=<token>');
        $this->line('  → Ou dans CLAUDE.md (section tokens agents, jamais commité)');
        $this->newLine();
        $this->warn('⚠ Ce token ne sera plus jamais affiché. Copiez-le maintenant.');

        return 0;
    }

    private function listerTokens(): int
    {
        $agents = User::where('type_compte', 'agent_ia')->with('tokens')->get();

        if ($agents->isEmpty()) {
            $this->warn('Aucun agent IA trouvé.');
        }

        foreach ($agents as $agent) {
            $tokens = $agent->tokens->filter(fn($t) => ! $t->expires_at || $t->expires_at->isFuture());
            $this->newLine();
            $this->line("<fg=cyan>{$agent->nom_complet}</> ({$agent->agent_code})");

            if ($tokens->isEmpty()) {
                $this->line('  <fg=gray>— Aucun token actif</>');
                continue;
            }

            foreach ($tokens as $t) {
                $this->line('  ' . $this->ligneJeton($t));
            }
        }

        // CP-A4 R4 : jetons « mcp-sgt » émis sur des comptes humains (jeton manager des agents, étape 4 du § 11).
        $jetonsMcp = PersonalAccessToken::query()->where('name', self::NOM_JETON_MCP)
            ->where('tokenable_type', User::class)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('tokenable')->get()
            ->filter(fn ($t) => $t->tokenable && ! $t->tokenable->isAgentIa());
        $this->newLine();
        $this->line('<fg=cyan>Jetons ' . self::NOM_JETON_MCP . ' des comptes humains</>');
        if ($jetonsMcp->isEmpty()) {
            $this->line('  <fg=gray>— Aucun token actif</>');
        }
        foreach ($jetonsMcp as $t) {
            $this->line("  {$t->tokenable->nom_complet} ({$t->tokenable->username}) · " . $this->ligneJeton($t));
        }

        $this->newLine();
        return 0;
    }

    private function ligneJeton(PersonalAccessToken $t): string
    {
        $expire = $t->expires_at ? $t->expires_at->format('d/m/Y') : '∞';
        $utilise = $t->last_used_at ? $t->last_used_at->format('d/m/Y H:i') : 'jamais';

        return "ID #{$t->id} | {$t->name} | dernière utilisation : {$utilise} | expire : {$expire} | scopes : "
            . implode(', ', $t->abilities ?? []);
    }

    /**
     * CP-A4 R4 : révocation limitée aux jetons des comptes agents IA et aux jetons « mcp-sgt ».
     * Une erreur d'ID ne peut donc pas révoquer le jeton mobile ou une session d'un humain.
     */
    private function revoquerToken(int $tokenId): int
    {
        $jeton = PersonalAccessToken::with('tokenable')->find($tokenId);

        if (! $jeton) {
            $this->error("Token #{$tokenId} introuvable.");
            return 1;
        }

        $proprietaire = $jeton->tokenable;
        if (! $proprietaire instanceof User || (! $proprietaire->isAgentIa() && $jeton->name !== self::NOM_JETON_MCP)) {
            $this->error("Token #{$tokenId} ({$jeton->name}) refusé : il n’appartient ni à un agent IA ni à la famille "
                . self::NOM_JETON_MCP . '. Vérifiez l’ID avec --list.');
            return 1;
        }

        $jeton->delete();
        $this->info("✅ Token #{$tokenId} ({$jeton->name}) de {$proprietaire->nom_complet} révoqué.");

        return 0;
    }
}
