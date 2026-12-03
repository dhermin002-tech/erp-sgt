<?php

namespace Tests\Feature\Securite;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/** CP-A4 R4 (SEC-R10-001, SGT #400) : inventaire et révocation sûrs des jetons avant la bascule. */
class SgtAgentTokenTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $codex;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create(['nom' => 'Manager', 'prenom' => 'Recette']);
        $this->codex = User::factory()->create([
            'username' => 'agent.codex', 'agent_code' => 'codex', 'type_compte' => 'agent_ia', 'role' => 'agent', 'nom' => 'Codex', 'prenom' => '',
        ]);
    }

    public function test_list_affiche_la_derniere_utilisation_et_les_jetons_mcp_des_humains(): void
    {
        $jetonCodex = $this->codex->createToken('sgt_codex_20261201', ['taches:update'])->accessToken;
        $jetonCodex->forceFill(['last_used_at' => now()->setDate(2026, 12, 2)->setTime(9, 30)])->save();
        $jetonMcp = $this->manager->createToken('mcp-sgt', ['mcp:read', 'mcp:write'])->accessToken;
        $this->manager->createToken('mobile-sgt', ['mobile']);

        $this->artisan('sgt:agent-token', ['--list' => true])
            ->expectsOutputToContain("ID #{$jetonCodex->id} | sgt_codex_20261201 | dernière utilisation : 02/12/2026 09:30")
            ->expectsOutputToContain('Jetons mcp-sgt des comptes humains')
            ->expectsOutputToContain("ID #{$jetonMcp->id} | mcp-sgt | dernière utilisation : jamais")
            ->doesntExpectOutputToContain('mobile-sgt')
            ->assertSuccessful();
    }

    public function test_revoke_refuse_un_jeton_mobile_dun_humain(): void
    {
        $mobile = $this->manager->createToken('mobile-sgt', ['mobile'])->accessToken;

        $this->artisan('sgt:agent-token', ['--revoke' => $mobile->id])
            ->expectsOutputToContain('refusé')
            ->assertFailed();
        $this->assertModelExists($mobile);
    }

    public function test_revoke_supprime_un_jeton_agent_ou_mcp(): void
    {
        $agent = $this->codex->createToken('sgt_codex_20261201', ['taches:update'])->accessToken;
        $mcp = $this->manager->createToken('mcp-sgt', ['mcp:read', 'mcp:write'])->accessToken;

        $this->artisan('sgt:agent-token', ['--revoke' => $agent->id])->assertSuccessful();
        $this->artisan('sgt:agent-token', ['--revoke' => $mcp->id])->assertSuccessful();
        $this->assertSame(0, PersonalAccessToken::count());

        $this->artisan('sgt:agent-token', ['--revoke' => 999999])->expectsOutputToContain('introuvable')->assertFailed();
    }
}
