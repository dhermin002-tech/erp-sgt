<?php

namespace Tests\Feature\Rapports;

use App\Models\NoteProjet;
use App\Models\PointAttention;
use App\Models\Projet;
use App\Models\ProjetInstantane;
use App\Models\RapportAgent;
use App\Models\RevueDoyen;
use App\Models\SousTache;
use App\Models\Tache;
use App\Models\User;
use App\Services\RapportProjetService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// RAPPORT-PROJETS-001 (SGT #390)
class RapportProjetsTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $membre;
    private User $autre;
    private User $agentIa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create();
        $this->membre  = User::factory()->create(['role' => 'agent']);
        $this->autre   = User::factory()->create(['role' => 'agent']);
        $this->agentIa = User::factory()->create(['role' => 'agent', 'type_compte' => 'agent_ia', 'agent_code' => 'project-agent']);
    }

    private function tache(string $projet, array $attrs = [], ?User $responsable = null): Tache
    {
        // PROJETS-001 : le projet existe dans le référentiel avant la tâche (plus de création implicite).
        Projet::synchroniser($projet);
        $t = Tache::factory()->create(['projet' => $projet, 'createur_id' => $this->manager->id, ...$attrs]);
        if ($responsable) {
            $t->responsables()->attach($responsable);
        }

        return $t;
    }

    // ── Clé et regroupement des variantes ────────────────────────────────────
    public function test_les_variantes_d_ecriture_donnent_la_meme_cle(): void
    {
        $this->assertSame('ERPSUPISTEM', Projet::cle("ERP SUP'ISTEM"));
        $this->assertSame('ERPSUPISTEM', Projet::cle('ERP-SUPISTEM'));
        $this->assertSame('ERPSUPISTEM', Projet::cle('erp-sup'));
        $this->assertSame('ERPSUPISTEM', Projet::cle("ERP SUP'MGT"));
        $this->assertSame('MONESPACESUP', Projet::cle('MONESPACE'));
        $this->assertSame('SANSPROJET', Projet::cle(null));
        $this->assertSame('SANSPROJET', Projet::cle('  '));
    }

    public function test_projet_deduit_du_titre_quand_le_champ_est_vide(): void
    {
        $this->assertSame("ERP SUP'MGT", Projet::libelleDe(null, "[ERP SUP'MGT] Corriger les notes"));
        $this->assertSame('ERP-ASSG', Projet::libelleDe('', '[ERP-ASSG · Sprint 9] Paiements'));
        $this->assertSame('CCPE', Projet::libelleDe(null, 'CCPE — S5 Mise en service'));
        $this->assertSame('KayClone', Projet::libelleDe(null, 'KayClone S4 — Matériel et audit'));
        $this->assertNull(Projet::libelleDe(null, '[PERF-001] Index manquants'));
        $this->assertNull(Projet::libelleDe(null, 'AUDIT-ESP-001 — Audit complet'));
        $this->assertNull(Projet::libelleDe(null, '[DONE] Ancienne tâche'));
        $this->assertNull(Projet::libelleDe(null, 'Corriger le bug du menu'));
        $this->assertSame('SGT', Projet::libelleDe('SGT', 'CCPE — titre trompeur'));
        $this->assertSame('CUMC-CO', Projet::libelleDe(null, 'CUMC-CO: Formations des Agents'));
        $this->assertNull(Projet::libelleDe(null, '[SYNC-P0] Synchronisation'));
        $this->assertSame('CUMCCO', Projet::libelleDe(null, 'Achat matériel Informatique & Réseau — CUMCCO'));
        $this->assertSame('SGT KAYTECH', Projet::libelleDe(null, 'SGT KAYTECH'));
        $this->assertSame('SGT', Projet::cle('SGT KAYTECH'));

        $this->tache('ERP-SUPISTEM');
        $this->tache('', ['titre' => "[PORTAIL + ERP SUP'MGT] Bascule"]);
        $p = app(RapportProjetService::class)->portefeuille($this->manager);
        $this->assertSame(2, $p->firstWhere('code', 'ERPSUPISTEM')['stats']['nb_taches']);
        $this->assertSame("ERP Sup'ISTEM", $p->firstWhere('code', 'ERPSUPISTEM')['libelle']);
    }

    public function test_code_force_en_majuscules(): void
    {
        $p = Projet::create(['code' => 'ccpe', 'libelle' => 'CCPE']);
        $this->assertSame('CCPE', $p->fresh()->code);
    }

    public function test_portefeuille_regroupe_les_variantes_en_un_seul_projet(): void
    {
        $this->tache("ERP SUP'ISTEM", [], $this->membre);
        $this->tache('ERP-SUPISTEM', [], $this->membre);
        $this->tache('SGT', [], $this->membre);

        $p = app(RapportProjetService::class)->portefeuille($this->manager);
        $this->assertCount(2, $p);
        $this->assertSame(2, $p->firstWhere('code', 'ERPSUPISTEM')['stats']['nb_taches']);
    }

    // ── Calcul de l'avancement ───────────────────────────────────────────────
    public function test_avancement_pondere_par_priorite_et_sous_taches(): void
    {
        $termine = $this->tache('SGT', ['statut' => 'termine', 'priorite' => 'urgente', 'progression' => 40]); // 100 × 4
        $avecEtapes = $this->tache('SGT', ['priorite' => 'normale', 'progression' => 90]);                    // 50 × 2
        SousTache::create(['tache_id' => $avecEtapes->id, 'titre' => 'a', 'termine' => true, 'ordre' => 1]);
        SousTache::create(['tache_id' => $avecEtapes->id, 'titre' => 'b', 'termine' => false, 'ordre' => 2]);
        $this->tache('SGT', ['priorite' => 'basse', 'progression' => 20]);                                     // 20 × 1
        $this->tache('SGT', ['statut' => 'en_arret', 'priorite' => 'urgente', 'progression' => 0]);            // exclu

        $s = app(RapportProjetService::class)->portefeuille($this->manager)->first()['stats'];
        // (400 + 100 + 20) / 7 = 74,3
        $this->assertSame(74, $s['avancement']);
        $this->assertSame(4, $s['nb_taches']);
        $this->assertSame(1, $s['nb_terminees']);
        $this->assertSame(1, $s['nb_en_arret']);
    }

    public function test_tache_en_retard_et_figee_sont_detectees(): void
    {
        $t = $this->tache('SGT', ['date_echeance' => now()->subDays(3)->format('Y-m-d'), 'statut' => 'en_cours']);
        Tache::whereKey($t->id)->update(['updated_at' => now()->subDays(40)]);

        $s = app(RapportProjetService::class)->portefeuille($this->manager)->first()['stats'];
        $this->assertSame(1, $s['nb_en_retard']);
        $this->assertSame(1, $s['nb_figees']);
    }

    // ── Pages web et cloisonnement ───────────────────────────────────────────
    public function test_manager_voit_portefeuille_et_fiche_avec_revues(): void
    {
        $this->tache('SGT', ['titre' => 'Grand titre SGT']);
        $projet = Projet::synchroniser('SGT');
        RevueDoyen::create(['projet_id' => $projet->id, 'doyen_code' => 'le-doyen-kt', 'domaine' => 'technique',
            'verdict' => 'corrections', 'score' => 66, 'contenu' => 'Rapport complet du doyen', 'revue_le' => now()]);

        $this->actingAs($this->manager)->get('/projets')->assertOk()->assertSee('SGT');
        $this->actingAs($this->manager)->get('/projets/SGT')->assertOk()
            ->assertSee('Grand titre SGT')->assertSee('Rapport complet du doyen')->assertSee('66/100');
    }

    public function test_membre_ne_voit_que_ses_projets_et_jamais_les_revues(): void
    {
        $this->tache('SGT', ['titre' => 'Ma tâche'], $this->membre);
        $this->tache('CCPE', ['titre' => 'Tâche secrète'], $this->autre);
        $projet = Projet::synchroniser('SGT');
        Projet::synchroniser('CCPE');
        RevueDoyen::create(['projet_id' => $projet->id, 'doyen_code' => 'le-doyen-kt', 'domaine' => 'technique',
            'verdict' => 'refuse', 'contenu' => 'Contenu confidentiel', 'revue_le' => now()]);

        $this->actingAs($this->membre)->get('/projets')->assertOk()->assertSee('SGT')->assertDontSee('CCPE');
        $this->actingAs($this->membre)->get('/projets/SGT')->assertOk()
            ->assertSee('Ma tâche')->assertDontSee('Contenu confidentiel')->assertDontSee('Revues des doyens');
        $this->actingAs($this->membre)->get('/projets/CCPE')->assertNotFound();
    }

    public function test_invite_redirige_vers_login(): void
    {
        $this->get('/rapports/projets')->assertRedirect('/login');
    }

    public function test_membre_ajoute_une_note_mais_pas_un_point(): void
    {
        $this->tache('SGT', [], $this->membre);
        Projet::synchroniser('SGT');

        $this->actingAs($this->membre)->post('/rapports/projets/SGT/notes', ['contenu' => 'Note du membre'])->assertRedirect();
        $this->assertDatabaseHas('notes_projet', ['contenu' => 'Note du membre', 'auteur_id' => $this->membre->id, 'epinglee' => false]);

        $this->actingAs($this->membre)->post('/rapports/projets/SGT/points', ['gravite' => 'P1', 'libelle' => 'x'])->assertForbidden();
        $this->actingAs($this->autre)->post('/rapports/projets/SGT/notes', ['contenu' => 'Intrus'])->assertNotFound();
    }

    public function test_manager_ajoute_et_leve_un_point_puis_decide_une_revue(): void
    {
        $this->tache('SGT');
        $projet = Projet::synchroniser('SGT');

        $this->actingAs($this->manager)->post('/rapports/projets/SGT/points', ['gravite' => 'P0', 'libelle' => 'Sauvegarde absente'])->assertRedirect();
        $point = PointAttention::firstOrFail();
        $this->assertSame('ouvert', $point->statut);

        $this->actingAs($this->membre)->patch("/rapports/points/{$point->id}/lever")->assertForbidden();
        $this->actingAs($this->manager)->patch("/rapports/points/{$point->id}/lever", ['motif_levee' => 'Fait'])->assertRedirect();
        $this->assertSame('leve', $point->fresh()->statut);

        $revue = RevueDoyen::create(['projet_id' => $projet->id, 'doyen_code' => 'audit', 'domaine' => 'audit', 'verdict' => 'favorable', 'revue_le' => now()]);
        $this->actingAs($this->manager)->patch("/rapports/revues/{$revue->id}/decision", ['decision_manager' => 'go'])->assertRedirect();
        $this->assertSame('go', $revue->fresh()->decision_manager);
    }

    // ── API (outils MCP) ─────────────────────────────────────────────────────
    public function test_api_agent_publie_une_revue_rejouable_sans_doublon(): void
    {
        Projet::synchroniser('SGT');
        Sanctum::actingAs($this->agentIa, ['rapports:create', 'taches:read']);
        $corps = ['doyen_code' => 'le-doyen-bd-kt', 'domaine' => 'bdd', 'verdict' => 'corrections', 'score' => 66,
            'contenu' => 'MLD', 'empreinte' => str_repeat('a', 64)];

        $this->postJson('/api/v1/projets/sgt/revues', $corps)->assertCreated();
        $this->postJson('/api/v1/projets/SGT/revues', $corps)->assertOk();
        $this->assertSame(1, RevueDoyen::count());
        $this->assertSame($this->agentIa->id, RevueDoyen::first()->auteur_id);
    }

    public function test_api_score_hors_plage_et_verdict_inconnu_refuses(): void
    {
        Projet::synchroniser('SGT');
        Sanctum::actingAs($this->manager, ['mcp:write']);
        $this->postJson('/api/v1/projets/SGT/revues', ['doyen_code' => 'x', 'domaine' => 'x', 'verdict' => 'super', 'score' => 120])
            ->assertUnprocessable()->assertJsonValidationErrors(['verdict', 'score']);
    }

    public function test_api_code_inconnu_renvoie_422_avec_codes_valides(): void
    {
        Projet::synchroniser('SGT');
        Sanctum::actingAs($this->manager, ['mcp:write']);
        $this->postJson('/api/v1/projets/INCONNU/points-attention', ['gravite' => 'P1', 'libelle' => 'x'])
            ->assertUnprocessable()->assertJsonFragment(['codes_valides' => ['SANSPROJET', 'SGT']]);
        $this->assertNull(Projet::where('code', 'INCONNU')->first());
    }

    public function test_api_membre_ne_peut_ni_publier_de_revue_ni_lire_les_revues(): void
    {
        $this->tache('SGT', [], $this->membre);
        $projet = Projet::synchroniser('SGT');
        RevueDoyen::create(['projet_id' => $projet->id, 'doyen_code' => 'x', 'domaine' => 'x', 'verdict' => 'refuse', 'revue_le' => now()]);
        Sanctum::actingAs($this->membre, ['mcp:read', 'mcp:write']);

        $this->postJson('/api/v1/projets/SGT/revues', ['doyen_code' => 'faux', 'domaine' => 'x', 'verdict' => 'valide'])->assertForbidden();
        $this->getJson('/api/v1/projets/SGT')->assertOk()->assertJsonPath('data.revues', []);
        $this->getJson('/api/v1/projets')->assertOk()->assertJsonPath('data.0.derniere_revue', null);
    }

    public function test_api_signaler_et_lever_un_point(): void
    {
        Projet::synchroniser('SGT');
        Sanctum::actingAs($this->agentIa, ['rapports:create']);
        $id = $this->postJson('/api/v1/projets/SGT/points-attention', ['gravite' => 'P1', 'libelle' => 'CSP absente'])
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/points-attention/$id/lever", ['motif_levee' => 'CSP ajoutée'])->assertOk();
        $this->assertSame('leve', PointAttention::find($id)->statut);
        $this->assertSame('agent', PointAttention::find($id)->origine);
    }

    // ── Rapports d'agents : correctifs de sécurité ──────────────────────────
    public function test_api_rapports_agents_cloisonnes_hors_manager(): void
    {
        $r = RapportAgent::create(['user_id' => $this->autre->id, 'projet' => 'SGT', 'type' => 'session', 'titre' => 'Rapport de B', 'contenu' => 'secret']);
        Sanctum::actingAs($this->membre, ['mcp:read']);

        $this->getJson('/api/v1/rapports-agents')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/rapports-agents/{$r->id}")->assertNotFound();

        Sanctum::actingAs($this->manager, ['mcp:read']);
        $this->getJson('/api/v1/rapports-agents')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_api_publier_rapport_accepte_un_jeton_oauth_mcp_write(): void
    {
        Sanctum::actingAs($this->manager, ['mcp:read', 'mcp:write']);
        $this->postJson('/api/v1/rapports-agents', ['projet' => 'SGT', 'type' => 'synthese', 'titre' => 'Synthèse', 'contenu' => 'Contenu de synthèse'])
            ->assertCreated();
    }

    // ── Rapport du soir ──────────────────────────────────────────────────────
    public function test_rapport_du_soir_relancable_sans_doublon(): void
    {
        $t = $this->tache('ERP-SUPISTEM', ['statut' => 'termine', 'progression' => 100]);
        Tache::whereKey($t->id)->update(['terminee_at' => now()]);
        $this->tache("ERP SUP'ISTEM", ['progression' => 0]);

        $this->artisan('sgt:rapport-projets-soir')->assertSuccessful();
        $this->artisan('sgt:rapport-projets-soir')->assertSuccessful();

        $projet = Projet::where('code', 'ERPSUPISTEM')->firstOrFail();
        $this->assertSame(1, ProjetInstantane::where('projet_id', $projet->id)->count());
        $this->assertSame(50, ProjetInstantane::first()->avancement);
        $this->assertSame(1, RapportAgent::where('type', 'synthese')->where('projet', 'ERPSUPISTEM')->count());
        $this->assertStringContainsString('#' . $t->id, RapportAgent::where('type', 'synthese')->first()->contenu);
        $this->assertEqualsCanonicalizing(['ERP-SUPISTEM', "ERP SUP'ISTEM"], $projet->alias);
    }

    public function test_rapport_du_soir_utilise_le_jour_de_libreville(): void
    {
        $this->tache('SGT');
        // 23 h 30 UTC le 30/11 = 00 h 30 le 01/12 à Libreville
        $this->travelTo(CarbonImmutable::parse('2026-11-30 23:30:00', 'UTC'));
        $this->artisan('sgt:rapport-projets-soir')->assertSuccessful();
        $this->assertSame('2026-12-01', ProjetInstantane::first()->jour->format('Y-m-d'));
    }

    public function test_pas_de_synthese_sans_activite(): void
    {
        $t = $this->tache('SGT');
        Tache::whereKey($t->id)->update(['updated_at' => now()->subDays(2)]);
        $this->artisan('sgt:rapport-projets-soir')->assertSuccessful();
        $this->assertSame(0, RapportAgent::where('type', 'synthese')->count());
        $this->assertSame(1, ProjetInstantane::count());
    }

    // ── Correctifs du contrôle G2 et du contrôle design ──────────────────────
    public function test_membre_ne_voit_pas_le_rapport_d_evolution_ni_les_taches_des_autres(): void
    {
        $this->tache('SGT', ['titre' => 'Ma tâche'], $this->membre);
        $t = $this->tache('SGT', ['titre' => 'Tâche réservée', 'statut' => 'termine'], $this->autre);
        Tache::whereKey($t->id)->update(['terminee_at' => now()]);
        $this->artisan('sgt:rapport-projets-soir')->assertSuccessful();

        $this->actingAs($this->manager)->get('/projets/SGT')->assertOk()->assertSee('Tâche réservée');
        $this->actingAs($this->membre)->get('/projets/SGT')->assertOk()->assertDontSee('Tâche réservée');
        Sanctum::actingAs($this->membre, ['mcp:read']);
        $this->getJson('/api/v1/projets/SGT')->assertOk()->assertJsonPath('data.dernier_rapport_evolution', null);
    }

    public function test_membre_ne_peut_pas_publier_une_synthese(): void
    {
        Sanctum::actingAs($this->membre, ['mcp:write']);
        $this->postJson('/api/v1/rapports-agents', ['projet' => 'SGT', 'type' => 'synthese', 'titre' => 'Fausse synthèse', 'contenu' => 'Contenu falsifié'])
            ->assertForbidden();
    }

    public function test_tache_d_un_autre_projet_refusee(): void
    {
        Projet::synchroniser('SGT');
        $autre = $this->tache('CCPE');
        Sanctum::actingAs($this->manager, ['mcp:write']);
        $this->postJson('/api/v1/projets/SGT/points-attention', ['gravite' => 'P2', 'libelle' => 'x', 'tache_id' => $autre->id])
            ->assertUnprocessable();
        $this->assertSame(0, PointAttention::count());
    }

    public function test_code_inconnu_pour_un_membre_renvoie_404_sans_liste(): void
    {
        Projet::synchroniser('SGT');
        Sanctum::actingAs($this->membre, ['mcp:write']);
        $this->postJson('/api/v1/projets/INCONNU/notes', ['contenu' => 'x'])->assertNotFound()->assertJsonMissing(['codes_valides' => ['SANSPROJET', 'SGT']]);
    }

    public function test_portefeuille_met_les_projets_en_rouge_en_tete(): void
    {
        $this->tache('CALME');
        $this->tache('URGENT', ['date_echeance' => now()->subDays(2)->format('Y-m-d'), 'statut' => 'en_cours']);
        Tache::where('projet', 'CALME')->update(['updated_at' => now()->addMinute()]);

        $codes = app(RapportProjetService::class)->portefeuille($this->manager)->pluck('code')->all();
        $this->assertSame(['URGENT', 'CALME'], $codes);
    }

    public function test_saisie_libre_ne_cree_jamais_de_projet(): void
    {
        // PROJETS-001 (R1, revue BDD B2) : une tâche n'invente plus de projet, elle va « à reclasser ».
        $t = Tache::factory()->create(['projet' => 'Nouveau Client', 'createur_id' => $this->manager->id]);
        $this->assertNull(Projet::where('code', 'NOUVEAUCLIENT')->first());
        $this->assertSame('SANSPROJET', $t->fresh()->projet);

        Projet::synchroniser('Nouveau Client');
        Projet::synchroniser('nouveau-client');
        $this->assertSame(['Nouveau Client', 'nouveau-client'], Projet::where('code', 'NOUVEAUCLIENT')->first()->alias);

        Sanctum::actingAs($this->manager, ['mcp:write']);
        $this->postJson('/api/v1/projets/NOUVEAUCLIENT/notes', ['contenu' => 'Disponible sans attendre 21 h'])->assertCreated();
    }

    public function test_note_epinglee_reservee_au_manager(): void
    {
        $this->tache('SGT', [], $this->membre);
        Projet::synchroniser('SGT');
        $this->actingAs($this->membre)->post('/rapports/projets/SGT/notes', ['contenu' => 'a', 'epinglee' => 1]);
        $this->assertFalse(NoteProjet::first()->epinglee);
    }
}
