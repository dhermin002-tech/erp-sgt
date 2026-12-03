<?php

namespace Tests\Feature\Securite;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[\PHPUnit\Framework\Attributes\Group('cp-a1-d2')]
class JetonsAgentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_necrit_rien_et_annonce_les_trois_comptes(): void
    {
        $this->artisan('sgt:jetons-agents', ['--dry-run' => true])
            ->expectsOutputToContain('claude-compte1')
            ->expectsOutputToContain('claude-compte2')
            ->expectsOutputToContain('codex')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_creation_reutilise_codex_et_attribue_uniquement_les_capacites_mcp(): void
    {
        $codex = User::factory()->create([
            'username' => 'agent.codex', 'agent_code' => 'codex', 'type_compte' => 'agent_ia',
            'nom' => 'Codex', 'prenom' => '', 'role' => 'agent',
        ]);
        $fichier = tempnam(storage_path('logs'), 'cpa1-');
        config([
            'logging.default' => 'recette-cpa1',
            'logging.channels.recette-cpa1' => ['driver' => 'single', 'path' => $fichier],
        ]);

        try {
            $this->assertSame(0, Artisan::call('sgt:jetons-agents', ['--creer' => true]));
            $sortie = Artisan::output();
            $this->assertDatabaseCount('users', 3);
            $this->assertDatabaseCount('personal_access_tokens', 3);
            $this->assertSame($codex->id, User::where('agent_code', 'codex')->firstOrFail()->id);

            $journal = file_get_contents($fichier);
            $this->assertStringContainsString('sgt:jetons-agents', $journal);

            foreach (['claude-compte1' => 'Claude compte 1', 'claude-compte2' => 'Claude compte 2', 'codex' => 'Codex'] as $code => $nom) {
                $compte = User::where('agent_code', $code)->firstOrFail();
                $this->assertSame($nom, $compte->nom_complet);
                $this->assertSame('agent', $compte->role);
                $this->assertTrue($compte->estCompteServiceAgent());
                $jeton = $compte->tokens()->sole();
                $this->assertSame(['mcp:read', 'mcp:write'], $jeton->abilities);
                $this->assertEqualsWithDelta(now()->addDays(90)->timestamp, $jeton->expires_at->timestamp, 30);
                $this->assertTrue(preg_match('/'.preg_quote((string) $jeton->id, '/').'\|\S+/', $sortie, $match) === 1);
                $secret = $match[0];
                $this->assertTrue(substr_count($sortie, $secret) === 1, 'Chaque jeton doit être imprimé une fois.');
                $this->assertFalse(str_contains($journal, $secret), 'Un jeton ne doit pas être journalisé.');
            }
        } finally {
            unlink($fichier);
        }
    }

    public function test_compte_manager_bloque_la_transaction_complete(): void
    {
        User::factory()->manager()->create([
            'username' => 'agent.claude-compte2', 'agent_code' => 'claude-compte2', 'type_compte' => 'agent_ia',
        ]);

        $this->artisan('sgt:jetons-agents', ['--dry-run' => true])->expectsOutputToContain('BLOQUANT')->assertExitCode(1);
        $this->artisan('sgt:jetons-agents', ['--creer' => true])->expectsOutputToContain('BLOQUANT')->assertExitCode(1);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public static function optionsInvalides(): array
    {
        return [
            [[]],
            [['--creer' => true, '--dry-run' => true]],
            [['--creer' => true, '--expires' => '0']],
            [['--creer' => true, '--expires' => '400']],
            [['--creer' => true, '--expires' => '90.5']],
        ];
    }

    #[DataProvider('optionsInvalides')]
    public function test_options_invalides_ne_creent_rien(array $options): void
    {
        $this->artisan('sgt:jetons-agents', $options)->assertExitCode(1);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
