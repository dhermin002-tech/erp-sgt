<?php

namespace Tests\Feature\Taches;

use App\Models\Projet;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * SEC-R10-001 (SGT #400) — barrière serveur : une tâche provisoire (cas B) n'est clôturée,
 * archivée, supprimée ou « dé-marquée » que par le manager humain (web, PWA, application mobile).
 * Les jetons d'agents (MCP, OAuth claude.ai, Codex, curl avec le jeton manager) sont refusés.
 */
class ClotureProvisoireTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $technicien;
    private Tache $provisoire;

    protected function setUp(): void
    {
        parent::setUp();

        Projet::synchroniser('SGT');
        $this->manager = User::factory()->manager()->create();
        $this->technicien = User::factory()->technicien()->create();
        $this->provisoire = $this->tache('[PROVISOIRE-CAS-B] Enregistrée après coup');
    }

    private function tache(string $description, string $statut = 'en_cours'): Tache
    {
        $tache = Tache::factory()->create(['projet' => 'SGT', 'statut' => $statut, 'description' => $description]);
        $tache->responsables()->attach($this->technicien->id);

        return $tache->fresh();
    }

    /** Jeton réel (pas de simulacre) : c'est sa liste de capacités qui distingue humain et agent. */
    private function jeton(array $capacites, ?User $user = null): self
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->withToken(($user ?? $this->manager)->createToken('recette', $capacites)->plainTextToken);
    }

    public static function jetonsAgents(): array
    {
        return [
            'jeton manager des agents (MCP local)' => [['mcp:read', 'mcp:write']],
            'connecteur OAuth claude.ai' => [['mcp:write']],
            'jeton générique' => [['*']],
            'jeton mobile détourné avec MCP' => [['mobile', 'mcp:write']],
        ];
    }

    // ── Marquage ─────────────────────────────────────────────────────────────

    public function test_le_marqueur_de_la_description_marque_la_tache_provisoire(): void
    {
        $this->assertTrue($this->provisoire->est_provisoire);
        $this->assertFalse($this->tache('Tâche planifiée normale')->est_provisoire);
        $this->assertTrue($this->tache('STATUT : PROVISOIRE — saisine en cours')->est_provisoire);
    }

    public function test_creation_api_marque_provisoire_par_marqueur_ou_parametre(): void
    {
        $this->jeton(['mcp:read', 'mcp:write'])->postJson('/api/v1/taches', [
            'titre' => 'Correctif livré hors SGT', 'projet' => 'SGT', 'responsables' => [$this->technicien->id],
            'description' => '[PROVISOIRE-CAS-B] preuves en commentaire', 'statut' => 'en_cours',
        ])->assertCreated()->assertJsonPath('data.est_provisoire', true);

        $this->jeton(['mcp:write'])->postJson('/api/v1/taches', [
            'titre' => 'Autre', 'projet' => 'SGT', 'responsables' => [$this->technicien->id], 'provisoire' => true,
        ])->assertCreated()->assertJsonPath('data.est_provisoire', true);
    }

    public function test_un_agent_ne_peut_pas_retirer_le_marquage_par_modification(): void
    {
        $this->jeton(['mcp:write'])->patchJson("/api/v1/taches/{$this->provisoire->id}", [
            'description' => 'Marqueur effacé', 'est_provisoire' => false,
        ])->assertOk();

        $this->assertTrue($this->provisoire->fresh()->est_provisoire);
    }

    // ── Agents refusés, par tous les chemins ────────────────────────────────

    #[DataProvider('jetonsAgents')]
    public function test_agent_ne_peut_pas_creer_une_tache_provisoire_deja_terminee(array $capacites): void
    {
        $avant = Tache::count();
        $this->jeton($capacites)->postJson('/api/v1/taches', [
            'titre' => 'Clôture directe', 'projet' => 'SGT', 'responsables' => [$this->technicien->id],
            'description' => '[PROVISOIRE-CAS-B]', 'statut' => 'termine',
        ])->assertForbidden();

        $this->assertSame($avant, Tache::count());
    }

    #[DataProvider('jetonsAgents')]
    public function test_agent_ne_peut_pas_cloturer_par_changement_de_statut(array $capacites): void
    {
        $this->jeton($capacites)->patchJson("/api/v1/taches/{$this->provisoire->id}/statut", ['statut' => 'termine'])
            ->assertForbidden();

        $this->assertSame('en_cours', $this->provisoire->fresh()->statut);
    }

    #[DataProvider('jetonsAgents')]
    public function test_agent_ne_peut_pas_cloturer_par_modification(array $capacites): void
    {
        $this->jeton($capacites)->patchJson("/api/v1/taches/{$this->provisoire->id}", ['statut' => 'termine', 'titre' => 'Nouveau titre'])
            ->assertForbidden();

        $tache = $this->provisoire->fresh();
        $this->assertSame('en_cours', $tache->statut);
        $this->assertNotSame('Nouveau titre', $tache->titre); // refus avant tout effet
    }

    public function test_synchronisation_mobile_refuse_un_jeton_qui_nest_pas_purement_mobile(): void
    {
        $url = "/api/v1/taches/{$this->provisoire->id}/synchroniser";
        foreach ([['*'], ['mobile', 'mcp:write']] as $i => $capacites) {
            $this->jeton($capacites)->postJson($url, ['type' => 'statut', 'avant' => 'en_cours', 'statut' => 'termine', 'operation' => 'cloture'.$i])
                ->assertForbidden();
        }

        $this->assertSame('en_cours', $this->provisoire->fresh()->statut);
        $this->assertDatabaseCount('actions_mobiles_synchronisees', 0); // l'anti-rejeu n'a rien consommé
    }

    public function test_agent_ne_peut_ni_archiver_ni_supprimer_une_tache_provisoire(): void
    {
        $this->jeton(['mcp:read', 'mcp:write'])->patchJson("/api/v1/taches/{$this->provisoire->id}/archiver")->assertForbidden();
        $this->jeton(['mcp:read', 'mcp:write'])->deleteJson("/api/v1/taches/{$this->provisoire->id}")->assertForbidden();

        $tache = Tache::withTrashed()->find($this->provisoire->id);
        $this->assertNull($tache->archived_at);
        $this->assertNull($tache->deleted_at);
    }

    public function test_compte_agent_ia_avec_jeton_codex_est_refuse(): void
    {
        $codex = User::factory()->create(['type_compte' => 'agent_ia', 'agent_code' => 'codex', 'role' => 'manager']);
        $this->provisoire->responsables()->attach($codex->id);

        $this->jeton(['taches:create', 'taches:update', 'taches:read', 'mcp:read', 'mcp:write'], $codex)
            ->patchJson("/api/v1/taches/{$this->provisoire->id}/statut", ['statut' => 'termine'])->assertForbidden();

        $this->assertSame('en_cours', $this->provisoire->fresh()->statut);
    }

    public function test_un_agent_ne_peut_pas_lever_le_marquage(): void
    {
        $this->jeton(['mcp:read', 'mcp:write'])->patchJson("/api/v1/taches/{$this->provisoire->id}/provisoire/lever")
            ->assertForbidden(); // route réservée au jeton « mobile »
        $this->jeton(['mobile', 'mcp:write'])->patchJson("/api/v1/taches/{$this->provisoire->id}/provisoire/lever")
            ->assertForbidden();

        $this->assertTrue($this->provisoire->fresh()->est_provisoire);
    }

    public function test_humain_non_manager_ne_cloture_pas_une_tache_provisoire_sur_le_web(): void
    {
        $this->actingAs($this->technicien)->patchJson(route('taches.statut', $this->provisoire), ['statut' => 'termine'])
            ->assertForbidden();
        $this->actingAs($this->technicien)->patch(route('taches.provisoire.lever', $this->provisoire))->assertForbidden();

        $this->assertSame('en_cours', $this->provisoire->fresh()->statut);
        $this->assertTrue($this->provisoire->fresh()->est_provisoire);
    }

    // ── Manager humain autorisé ─────────────────────────────────────────────

    public function test_manager_humain_cloture_depuis_le_web(): void
    {
        $this->actingAs($this->manager)->patchJson(route('taches.statut', $this->provisoire), ['statut' => 'termine'])
            ->assertOk()->assertJsonPath('statut', 'termine');

        $this->assertSame('termine', $this->provisoire->fresh()->statut);
    }

    public function test_manager_humain_cloture_par_le_formulaire_web(): void
    {
        $tache = $this->provisoire;
        $this->actingAs($this->manager)->put(route('taches.update', $tache), [
            'titre' => $tache->titre, 'projet_id' => $tache->projet_id, 'description' => $tache->description,
            'responsables' => [$this->technicien->id], 'statut' => 'termine', 'progression' => 100, 'priorite' => 'normale',
        ])->assertRedirect(route('taches.show', $tache));

        $this->assertSame('termine', $tache->fresh()->statut);
    }

    public function test_manager_humain_cloture_depuis_l_application_mobile(): void
    {
        $this->jeton(['mobile'])->patchJson("/api/v1/taches/{$this->provisoire->id}/statut", ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $this->provisoire->fresh()->statut);

        $autre = $this->tache('[PROVISOIRE-CAS-B] deuxième');
        $this->jeton(['mobile'])->postJson("/api/v1/taches/{$autre->id}/synchroniser",
            ['type' => 'statut', 'avant' => 'en_cours', 'statut' => 'termine', 'operation' => 'cloture1'])->assertNoContent();
        $this->assertSame('termine', $autre->fresh()->statut);
    }

    // ── Levée du marquage ───────────────────────────────────────────────────

    public function test_levee_du_marquage_par_le_manager_sur_le_web_puis_circuit_normal(): void
    {
        $this->actingAs($this->manager)->patch(route('taches.provisoire.lever', $this->provisoire), ['motif' => 'Rapport T400 Validable'])
            ->assertRedirect(route('taches.show', $this->provisoire));

        $tache = $this->provisoire->fresh();
        $this->assertFalse($tache->est_provisoire);
        $this->assertSame($this->manager->id, $tache->provisoire_leve_par);
        $this->assertNotNull($tache->provisoire_leve_le);
        $this->assertDatabaseHas('commentaires', ['tache_id' => $tache->id, 'user_id' => $this->manager->id]);

        // Le marqueur toujours présent dans la description ne remarque pas la tâche.
        $this->jeton(['mcp:read', 'mcp:write'])->patchJson("/api/v1/taches/{$tache->id}", ['titre' => 'Titre corrigé'])->assertOk();
        $this->jeton(['mcp:read', 'mcp:write'])->patchJson("/api/v1/taches/{$tache->id}/statut", ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $tache->fresh()->statut);
    }

    public function test_levee_du_marquage_depuis_l_application_mobile(): void
    {
        $this->jeton(['mobile'])->patchJson("/api/v1/taches/{$this->provisoire->id}/provisoire/lever", ['motif' => 'Dispense écrite'])
            ->assertOk()->assertJsonPath('est_provisoire', false);

        $this->assertFalse($this->provisoire->fresh()->est_provisoire);
    }

    // ── Non-régression ──────────────────────────────────────────────────────

    public function test_tache_non_provisoire_comportement_inchange(): void
    {
        $normale = $this->tache('Tâche planifiée');
        $this->jeton(['mcp:read', 'mcp:write'])->patchJson("/api/v1/taches/{$normale->id}/statut", ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $normale->fresh()->statut);

        $creee = $this->jeton(['mcp:write'])->postJson('/api/v1/taches', [
            'titre' => 'Créée terminée', 'projet' => 'SGT', 'responsables' => [$this->technicien->id], 'statut' => 'termine',
        ])->assertCreated()->assertJsonPath('data.est_provisoire', false);
        $this->assertSame('termine', Tache::find($creee->json('data.id'))->statut);

        $archivee = $this->tache('Autre tâche', 'termine');
        $this->jeton(['mcp:write'])->patchJson("/api/v1/taches/{$archivee->id}/archiver")->assertNoContent();
        $this->assertNotNull($archivee->fresh()->archived_at);

        // Un non-manager reste refusé comme avant (règle existante, pas la nouvelle).
        $this->jeton(['mcp:write'], $this->technicien)->patchJson("/api/v1/taches/{$normale->id}/statut", ['statut' => 'en_cours'])->assertOk();
    }

    public function test_migration_est_reversible(): void
    {
        $this->assertTrue(Schema::hasColumns('taches', ['est_provisoire', 'provisoire_leve_le', 'provisoire_leve_par']));

        Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php']);
        $this->assertFalse(Schema::hasColumn('taches', 'est_provisoire'));

        Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php']);
        $this->assertTrue(Schema::hasColumn('taches', 'est_provisoire'));
    }
}
