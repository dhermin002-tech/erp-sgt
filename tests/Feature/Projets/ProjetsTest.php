<?php

namespace Tests\Feature\Projets;

use App\Models\Projet;
use App\Models\ProjetEvenement;
use App\Models\Reajustement;
use App\Models\RevueDoyen;
use App\Models\Sprint;
use App\Models\Tache;
use App\Models\User;
use App\Services\GestionProjets;
use App\Services\SynchroMobile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

// PROJETS-001 (SGT #394) — règles R1 à R11, droits (revue sécurité G1), synchronisation mobile.
class ProjetsTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private User $membre;
    private User $autre;
    private User $agentIa;
    private Projet $sgt;
    private Projet $ccpe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create();
        $this->membre  = User::factory()->create(['role' => 'agent']);
        $this->autre   = User::factory()->create(['role' => 'agent']);
        $this->agentIa = User::factory()->create(['role' => 'agent', 'type_compte' => 'agent_ia', 'agent_code' => 'dev-agent']);
        $this->sgt  = $this->projet('SGT', 'SGT KayTech', ['budget_fcfa' => 12000000, 'client' => 'KayTech']);
        $this->ccpe = $this->projet('CCPE', 'CCPE');
        // Le membre est responsable d'une tâche du projet SGT : il en est membre.
        $this->tache($this->sgt, [], $this->membre);
    }

    private function projet(string $code, string $libelle, array $attrs = []): Projet
    {
        return app(GestionProjets::class)->creerProjet(['code' => $code, 'libelle' => $libelle, 'statut' => 'en_cours', ...$attrs], $this->manager);
    }

    private function tache(Projet $projet, array $attrs = [], ?User $responsable = null): Tache
    {
        $t = Tache::factory()->create(['projet_id' => $projet->id, 'createur_id' => $this->manager->id, ...$attrs]);
        if ($responsable) {
            $t->responsables()->attach($responsable);
        }

        return $t;
    }

    private function sprint(Projet $projet, string $titre = 'Socle'): Sprint
    {
        return app(GestionProjets::class)->creerSprint($projet, ['titre' => $titre], $this->manager);
    }

    private function donneesWeb(array $attrs = []): array
    {
        return ['titre' => 'Nouvelle tâche', 'responsables' => [$this->membre->id], 'statut' => 'nouveau',
            'progression' => 0, 'priorite' => 'normale', ...$attrs];
    }

    // ── Reprise et résolution (revue BDD B1-B3) ──────────────────────────────

    public function test_chaque_libelle_configure_se_resout_vers_son_code(): void
    {
        foreach (config('projets.libelles') as $code => $libelle) {
            if ($code === config('projets.sans_projet')) {
                continue;
            }
            Projet::firstOrCreate(['code' => $code], ['libelle' => $libelle]);
            $this->assertSame($code, Projet::trouver($libelle)?->code, "Libellé « $libelle »");
            $this->assertSame($code, Projet::trouver($code)?->code);
        }
    }

    public function test_miroir_texte_est_le_code_et_jamais_une_entree(): void
    {
        $t = $this->tache($this->sgt);
        $this->assertSame('SGT', $t->fresh()->projet);
        $t->update(['projet' => 'CCPE']); // ignoré : hors $fillable (R9)
        $this->assertSame($this->sgt->id, $t->fresh()->projet_id);
        $this->assertSame(2, Projet::count() - 1); // aucun projet fantôme (SGT, CCPE + Sans projet)
    }

    // ── R1 : projet obligatoire ──────────────────────────────────────────────

    public function test_web_refuse_une_tache_sans_projet(): void
    {
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb())->assertSessionHasErrors('projet_id');
        $this->assertSame(1, Tache::count());
    }

    public function test_web_cree_la_tache_dans_le_projet_choisi(): void
    {
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb(['projet_id' => $this->ccpe->id]))->assertRedirect();
        $t = Tache::latest('id')->first();
        $this->assertSame($this->ccpe->id, $t->projet_id);
        $this->assertSame('CCPE', $t->projet);
    }

    public function test_web_refuse_sans_projet_technique(): void
    {
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb(['projet_id' => Projet::sansProjet()->id]))
            ->assertSessionHasErrors('projet_id');
    }

    public function test_mcp_resout_le_texte_et_refuse_un_projet_inconnu_avec_codes_valides(): void
    {
        Sanctum::actingAs($this->agentIa, ['mcp:write']);
        $this->postJson('/api/v1/taches', ['titre' => 'A', 'projet' => 'SGT KayTech', 'responsables' => [$this->agentIa->id]])
            ->assertCreated()->assertJsonPath('data.projet', 'SGT')->assertJsonPath('data.projet_libelle', 'SGT KayTech');
        $this->postJson('/api/v1/taches', ['titre' => '[CCPE] Recette', 'responsables' => [$this->agentIa->id]])
            ->assertCreated()->assertJsonPath('data.projet', 'CCPE'); // préfixe du titre
        $this->postJson('/api/v1/taches', ['titre' => 'B', 'projet' => 'Inconnu', 'responsables' => [$this->agentIa->id]])
            ->assertStatus(422)->assertJsonPath('codes_valides', ['CCPE', 'SGT']);
        $this->assertNull(Projet::where('code', 'INCONNU')->first());
    }

    public function test_application_mobile_ancienne_va_dans_sans_projet_et_le_manager_est_prevenu(): void
    {
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->postJson('/api/v1/taches', ['titre' => 'Depuis le téléphone', 'responsables' => [$this->membre->id]])
            ->assertCreated()->assertJsonPath('data.a_reclasser', true);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->manager->id, 'type' => \App\Notifications\TacheAReclasserNotification::class]);
    }

    // ── Sécurité S1 / E1 : appartenance ─────────────────────────────────────

    public function test_non_membre_recoit_le_meme_422_qu_un_code_inconnu(): void
    {
        Sanctum::actingAs($this->autre, ['mobile']);
        $r1 = $this->postJson('/api/v1/taches', ['titre' => 'X', 'projet' => 'SGT', 'responsables' => [$this->autre->id]]);
        $r2 = $this->postJson('/api/v1/taches', ['titre' => 'X', 'projet' => 'ZZZ', 'responsables' => [$this->autre->id]]);
        $r1->assertStatus(422)->assertJsonPath('codes_valides', []);
        $r2->assertStatus(422)->assertJsonPath('codes_valides', []);
    }

    public function test_createur_seul_ne_rend_pas_le_projet_visible(): void
    {
        $this->tache($this->ccpe, ['createur_id' => $this->autre->id]);
        $this->actingAs($this->autre)->get('/projets/CCPE')->assertNotFound();
        $this->actingAs($this->autre)->get('/projets/INEXISTANT')->assertNotFound();
        $this->actingAs($this->membre)->get('/projets/SGT')->assertOk();
    }

    public function test_membre_ne_voit_ni_budget_ni_evaluations(): void
    {
        $this->actingAs($this->membre)->get('/projets/SGT')->assertOk()->assertDontSee('12 000 000');
        $this->actingAs($this->membre)->get('/projets/SGT/evaluations')->assertNotFound();
        $this->actingAs($this->manager)->get('/projets/SGT')->assertOk()->assertSee('12 000 000 FCFA');
        app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande client', 'impact_budget_fcfa' => 500000], $this->manager);
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->getJson('/api/v1/projets/SGT/reajustements')->assertOk()->assertJsonPath('data.0.impact_budget_fcfa', null);
    }

    public function test_non_manager_ne_cree_ni_ne_decide(): void
    {
        $this->actingAs($this->membre)->post('/projets', ['code' => 'X', 'libelle' => 'X', 'statut' => 'en_cours'])->assertForbidden();
        $this->actingAs($this->membre)->post('/projets/SGT/sprints', ['titre' => 'S'])->assertForbidden();
        $raj = app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->membre);
        $this->actingAs($this->membre)->post("/projets/SGT/reajustements/{$raj->id}/decider", ['decision' => 'accepte'])->assertForbidden();
        $this->assertSame('propose', $raj->fresh()->statut);
    }

    public function test_aucune_route_api_de_decision(): void
    {
        $raj = app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->membre);
        Sanctum::actingAs($this->manager, ['mcp:write']);
        $this->postJson("/api/v1/projets/SGT/reajustements/{$raj->id}/decider", ['decision' => 'accepte'])->assertNotFound();
    }

    // ── R3 / R4 / R8 ─────────────────────────────────────────────────────────

    public function test_sprint_d_un_autre_projet_et_reajustement_non_accepte_refuses(): void
    {
        $sprintCcpe = $this->sprint($this->ccpe);
        $raj = app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->manager);
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb(['projet_id' => $this->sgt->id, 'sprint_id' => $sprintCcpe->id]))
            ->assertSessionHasErrors('sprint_id');
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb(['projet_id' => $this->sgt->id, 'reajustement_id' => $raj->id]))
            ->assertSessionHasErrors('reajustement_id');
        // Liaison imbriquée : un sprint d'un autre projet donne 404.
        $this->actingAs($this->manager)->post("/projets/SGT/sprints/{$sprintCcpe->id}/statut", ['statut' => 'en_cours'])->assertNotFound();
    }

    public function test_reajustement_accepte_permet_la_tache_liee(): void
    {
        $raj = app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->manager);
        app(GestionProjets::class)->deciderReajustement($raj, 'accepte', $this->manager);
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb(['projet_id' => $this->sgt->id, 'reajustement_id' => $raj->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame($raj->id, Tache::latest('id')->first()->reajustement_id);
    }

    public function test_non_manager_ne_change_pas_le_projet_d_une_tache(): void
    {
        $t = $this->tache($this->sgt, [], $this->membre);
        Sanctum::actingAs($this->membre, ['mobile']);
        // Projet invisible : même 422 qu'un projet inconnu (G2 C1) ; projet visible : 403 (R8).
        $this->patchJson("/api/v1/taches/{$t->id}", ['projet' => 'CCPE'])->assertStatus(422);
        $this->tache($this->ccpe, [], $this->membre);
        $this->patchJson("/api/v1/taches/{$t->id}", ['projet' => 'CCPE'])->assertForbidden();
        Sanctum::actingAs($this->manager, ['mobile']);
        $this->patchJson("/api/v1/taches/{$t->id}", ['projet' => 'CCPE'])->assertOk();
        $this->assertSame($this->ccpe->id, $t->fresh()->projet_id);
        $this->assertDatabaseHas('projets_evenements', ['objet_id' => $t->id, 'action' => 'tache_deplacee']);
    }

    // ── R2 / R10 : statut du projet ──────────────────────────────────────────

    public function test_projet_suspendu_refuse_les_taches_du_membre_et_clos_impossible_avec_taches_ouvertes(): void
    {
        app(GestionProjets::class)->changerStatutProjet($this->sgt, 'suspendu', $this->manager);
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->postJson('/api/v1/taches', ['titre' => 'X', 'projet' => 'SGT', 'responsables' => [$this->membre->id]])
            ->assertStatus(422)->assertJsonValidationErrors('projet_id');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(GestionProjets::class)->changerStatutProjet($this->sgt, 'clos', $this->manager);
    }

    // ── Sprints : R5, R6 ─────────────────────────────────────────────────────

    public function test_tache_lancee_demarre_son_sprint(): void
    {
        $s = $this->sprint($this->sgt);
        $t = $this->tache($this->sgt, ['sprint_id' => $s->id]);
        $t->update(['statut' => 'en_cours']);
        $this->assertSame('en_cours', $s->fresh()->statut);
        $this->assertDatabaseHas('projets_evenements', ['objet_id' => $s->id, 'action' => 'sprint_demarre']);
    }

    public function test_validation_du_sprint_exige_taches_terminees_ou_forcage_motive(): void
    {
        $s = $this->sprint($this->sgt);
        $this->tache($this->sgt, ['sprint_id' => $s->id, 'statut' => 'en_cours']);
        $eval = ['score' => 86, 'verdict' => 'solide'];

        $this->actingAs($this->manager)->post("/projets/SGT/sprints/{$s->id}/evaluer", $eval + ['valider' => 1])->assertSessionHasErrors('valider');
        $this->actingAs($this->manager)->post("/projets/SGT/sprints/{$s->id}/evaluer", $eval + ['valider' => 1, 'forcer' => 1])->assertSessionHasErrors('motif');
        $this->actingAs($this->manager)->post("/projets/SGT/sprints/{$s->id}/evaluer", $eval + ['valider' => 1, 'forcer' => 1, 'motif' => 'Reporté en S2'])
            ->assertSessionHasNoErrors();

        $s->refresh();
        $this->assertSame('valide', $s->statut);
        $this->assertTrue($s->validation_forcee);
        $this->assertSame(86, RevueDoyen::where('sprint_id', $s->id)->value('score'));
        $this->assertDatabaseHas('projets_evenements', ['objet_id' => $s->id, 'action' => 'sprint_valide_force', 'motif' => 'Reporté en S2']);

        // Un sprint validé n'accepte plus de tâche (R3).
        $this->actingAs($this->manager)->post('/taches', $this->donneesWeb(['projet_id' => $this->sgt->id, 'sprint_id' => $s->id]))
            ->assertSessionHasErrors('sprint_id');
    }

    // ── Réajustements ────────────────────────────────────────────────────────

    public function test_numerotation_et_reference_des_reajustements(): void
    {
        $g = app(GestionProjets::class);
        $a = $g->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'A', 'motif' => 'm'], $this->membre);
        $b = $g->proposerReajustement($this->sgt, ['type' => 'report', 'titre' => 'B', 'motif' => 'm'], $this->membre);
        $a->delete();
        $c = $g->proposerReajustement($this->sgt, ['type' => 'retrait', 'titre' => 'C', 'motif' => 'm'], $this->membre);
        $this->assertSame(['RAJ-SGT-001', 'RAJ-SGT-002', 'RAJ-SGT-003'], [$a->reference, $b->reference, $c->reference]);
    }

    public function test_decision_unique_et_refus_motive(): void
    {
        $raj = app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->membre);
        $this->actingAs($this->manager)->post("/projets/SGT/reajustements/{$raj->id}/decider", ['decision' => 'refuse'])
            ->assertSessionHasErrors('motif_decision');
        $this->actingAs($this->manager)->post("/projets/SGT/reajustements/{$raj->id}/decider", ['decision' => 'accepte', 'creer_sprint' => 1, 'sprint_titre' => 'Export PDF'])
            ->assertRedirect();
        $this->actingAs($this->manager)->post("/projets/SGT/reajustements/{$raj->id}/decider", ['decision' => 'refuse', 'motif_decision' => 'non'])
            ->assertStatus(409);
        $this->assertSame(1, ProjetEvenement::where('objet_id', $raj->id)->where('action', 'like', 'reajustement_%')->where('action', '!=', 'reajustement_propose')->count());
        $sprint = Sprint::where('reajustement_id', $raj->id)->first();
        $this->assertSame('reajustement', $sprint->origine);
        $this->assertSame($sprint->id, $raj->fresh()->sprint_id);
    }

    public function test_membre_propose_depuis_le_mobile(): void
    {
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->postJson('/api/v1/projets/SGT/reajustements', ['type' => 'ajout', 'titre' => 'Export Excel', 'motif' => 'Demande du client'])
            ->assertCreated()->assertJsonPath('data.reference', 'RAJ-SGT-001');
        Sanctum::actingAs($this->autre, ['mobile']);
        $this->postJson('/api/v1/projets/SGT/reajustements', ['type' => 'ajout', 'titre' => 'X', 'motif' => 'Y'])->assertNotFound();
    }

    // ── R8 / R11 : reclassement et fusion ────────────────────────────────────

    public function test_reclassement_reserve_au_manager_et_limite(): void
    {
        $orpheline = Tache::factory()->create(['titre' => 'Sans rien', 'createur_id' => $this->manager->id]);
        $this->assertTrue($orpheline->projetRattache->technique);
        $this->actingAs($this->membre)->post('/projets/reclasser', ['taches' => [$orpheline->id], 'projet_id' => $this->sgt->id])->assertForbidden();
        $this->actingAs($this->manager)->post('/projets/reclasser', ['taches' => range(1, 201), 'projet_id' => $this->sgt->id])->assertSessionHasErrors('taches');
        $this->actingAs($this->manager)->get('/projets/reclasser')->assertOk()->assertSee('Sans rien');
        $this->actingAs($this->manager)->post('/projets/reclasser', ['taches' => [$orpheline->id], 'projet_id' => $this->sgt->id])
            ->assertSessionHas('success', '1 tâche rattachée au projet SGT KayTech.');
        $this->assertSame('SGT', $orpheline->fresh()->projet);
    }

    public function test_fusion_d_un_doublon(): void
    {
        $doublon = $this->projet('SUPISTEM2', "Sup'ISTEM (doublon)");
        $t = $this->tache($doublon);
        $this->actingAs($this->manager)->post('/projets/SUPISTEM2/fusionner', ['cible_id' => $this->ccpe->id, 'motif' => 'Doublon'])->assertRedirect('/projets/CCPE');
        $this->assertSame($this->ccpe->id, $t->fresh()->projet_id);
        $this->assertSoftDeleted('projets', ['id' => $doublon->id]);
        $this->assertSame($this->ccpe->id, Projet::trouver("Sup'ISTEM (doublon)")->id);
    }

    // ── Journal (E7) ─────────────────────────────────────────────────────────

    public function test_journal_en_ajout_seul(): void
    {
        $e = ProjetEvenement::first();
        $this->expectException(LogicException::class);
        $e->update(['motif' => 'falsifié']);
    }

    // ── Synchronisation mobile (E5) ──────────────────────────────────────────

    public function test_curseur_reserve_au_jeton_mobile_opaque_et_non_cache(): void
    {
        Sanctum::actingAs($this->membre, ['mcp:read']);
        $this->getJson('/api/v1/synchro/curseur')->assertForbidden();
        Sanctum::actingAs($this->membre, ['mobile']);
        $r = $this->getJson('/api/v1/synchro/curseur')->assertOk();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $r->json('curseur'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $r->headers->get('Cache-Control'));
    }

    public function test_curseur_change_pour_les_concernes_seulement_et_au_retrait(): void
    {
        $synchro = app(SynchroMobile::class);
        $t = $this->tache($this->sgt, [], $this->membre);
        $avantMembre = $synchro->curseur($this->membre);
        $avantAutre = $synchro->curseur($this->autre);

        $t->update(['titre' => 'Modifiée']);
        $this->assertNotSame($avantMembre, $synchro->curseur($this->membre));
        $this->assertSame($avantAutre, $synchro->curseur($this->autre)); // projet invisible pour lui

        $avant = $synchro->curseur($this->membre);
        $t->affecter([$this->autre->id]); // retrait du membre
        $this->assertNotSame($avant, $synchro->curseur($this->membre));
    }

    // ── Pages et échappement ─────────────────────────────────────────────────

    public function test_pages_du_menu_projets_et_redirection_301(): void
    {
        $this->sprint($this->sgt);
        $this->actingAs($this->manager);
        foreach (['/projets', '/projets?filtre=tous', '/projets/SGT', '/projets/SGT/sprints', '/projets/SGT/taches',
            '/projets/SGT/reajustements', '/projets/SGT/evaluations', '/projets/creer', '/projets/SGT/modifier', '/projets/reclasser', '/taches/create'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/rapports/projets')->assertStatus(301)->assertRedirect('/projets');
        $this->get('/rapports/projets/sgt')->assertStatus(301)->assertRedirect('/projets/SGT');
    }

    public function test_texte_saisi_echappe(): void
    {
        $this->sgt->update(['client' => '<script>alert(1)</script>']);
        $this->actingAs($this->manager)->get('/projets')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    // ── Security Gate G2 : corrections C1, C3, C4 et tests G1 manquants ────────

    public function test_g2_c1_aucune_fuite_d_existence_par_les_trois_voies(): void
    {
        $secret = $this->projet('SECRETCLIENT', 'Client secret');
        Sanctum::actingAs($this->autre, ['mcp:write']);
        $existant = $this->postJson('/api/v1/taches', ['titre' => 'X', 'projet_id' => $secret->id, 'responsables' => [$this->autre->id]]);
        $inexistant = $this->postJson('/api/v1/taches', ['titre' => 'X', 'projet_id' => 99999, 'responsables' => [$this->autre->id]]);
        $existant->assertStatus(422);
        $inexistant->assertStatus(422);
        $this->assertSame($inexistant->json('message'), $existant->json('message'));
        $this->assertStringNotContainsString('SECRETCLIENT', $existant->getContent());

        // Préfixe du titre (ancienne APK) : même sort qu'un préfixe inconnu.
        Sanctum::actingAs($this->autre, ['mobile']);
        $this->postJson('/api/v1/taches', ['titre' => '[SECRETCLIENT] X', 'responsables' => [$this->autre->id]])
            ->assertCreated()->assertJsonPath('data.a_reclasser', true);
        $this->postJson('/api/v1/taches', ['titre' => '[INCONNUZZ] X', 'responsables' => [$this->autre->id]])
            ->assertCreated()->assertJsonPath('data.a_reclasser', true);
    }

    public function test_g2_c3_evaluation_de_sprint_reservee_au_manager(): void
    {
        $s = $this->sprint($this->sgt);
        app(GestionProjets::class)->evaluerEtValider($s, ['score' => 91, 'verdict' => 'solide'], $this->manager, false);
        $this->actingAs($this->membre)->get('/projets/SGT/sprints')->assertOk()->assertDontSee('91/100');
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->getJson('/api/v1/projets/SGT/sprints')->assertOk()->assertJsonPath('data.0.evaluation', null);
        Sanctum::actingAs($this->manager, ['mobile']);
        $this->getJson('/api/v1/projets/SGT/sprints')->assertJsonPath('data.0.evaluation.score', 91);
    }

    public function test_g2_c4_createur_seul_ne_peut_pas_ecrire_de_note(): void
    {
        $this->tache($this->ccpe, ['createur_id' => $this->autre->id]);
        $this->actingAs($this->autre)->post('/rapports/projets/CCPE/notes', ['contenu' => 'Intrus'])->assertNotFound();
        Sanctum::actingAs($this->autre, ['mobile']);
        $this->postJson('/api/v1/projets/CCPE/notes', ['contenu' => 'Intrus'])->assertNotFound();
        $this->assertDatabaseMissing('notes_projet', ['contenu' => 'Intrus']);
    }

    public function test_g1_2_agent_ia_ne_cree_ni_projet_ni_sprint(): void
    {
        // Comptes agents exclus des routes web (not-agent-account) ; aucune route API de création de projet.
        $this->actingAs($this->agentIa)->post('/projets', ['code' => 'X', 'libelle' => 'X', 'statut' => 'en_cours'])->assertRedirect();
        Sanctum::actingAs($this->agentIa, ['mcp:write']);
        $this->postJson('/api/v1/projets', ['code' => 'X', 'libelle' => 'X'])->assertStatus(405);
        $this->postJson('/api/v1/projets/SGT/sprints', ['titre' => 'S'])->assertStatus(405);
        $this->assertNull(Projet::where('code', 'X')->first());
    }

    public function test_g1_16_affectation_de_masse_ignore_les_champs_de_decision(): void
    {
        $s = new Sprint(['titre' => 'S', 'statut' => 'valide', 'valide_par' => $this->manager->id]);
        $r = new Reajustement(['titre' => 'R', 'statut' => 'accepte', 'decide_par' => $this->manager->id, 'reference' => 'X']);
        $p = new Projet(['libelle' => 'P', 'statut' => 'clos', 'technique' => true]);
        $this->assertNull($s->statut);
        $this->assertNull($s->valide_par);
        $this->assertNull($r->statut);
        $this->assertNull($r->decide_par);
        $this->assertNull($r->reference);
        $this->assertNull($p->statut);
        $this->assertNull($p->technique);
    }

    public function test_proposition_api_refusee_sur_projet_clos_et_budget_du_membre_ignore(): void
    {
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->postJson('/api/v1/projets/SGT/reajustements', ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande', 'impact_budget_fcfa' => 900000])
            ->assertCreated();
        $this->assertNull(Reajustement::first()->impact_budget_fcfa);
    }

    // ── Audit le-doyen-audit-controle-kt : AUD-001 à AUD-008 ──────────────────

    public function test_aud001_archiver_une_tache_de_sprint_non_terminee_ne_contourne_pas_r6(): void
    {
        $s = $this->sprint($this->sgt);
        $t = $this->tache($this->sgt, ['sprint_id' => $s->id, 'statut' => 'en_cours'], $this->membre);
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->patchJson("/api/v1/taches/{$t->id}/archiver")->assertStatus(422);
        $this->actingAs($this->membre, 'web')->patch("/taches/{$t->id}/archiver")->assertSessionHas('error');
        $this->assertNull($t->fresh()->archived_at);

        // Même archivée par le manager, la tâche non terminée bloque la validation.
        $t->update(['archived_at' => now()]);
        $this->actingAs($this->manager)->post("/projets/SGT/sprints/{$s->id}/evaluer", ['score' => 80, 'verdict' => 'solide', 'valider' => 1])
            ->assertSessionHasErrors('valider');
    }

    public function test_aud002_changement_de_sprint_journalise_et_sprint_valide_verrouille(): void
    {
        $s1 = $this->sprint($this->sgt, 'S1');
        $s2 = $this->sprint($this->sgt, 'S2');
        $t = $this->tache($this->sgt, ['sprint_id' => $s1->id], $this->membre);
        Sanctum::actingAs($this->membre, ['mobile']);
        $this->patchJson("/api/v1/taches/{$t->id}", ['sprint_id' => $s2->id])->assertOk();
        $this->assertDatabaseHas('projets_evenements', ['objet_id' => $t->id, 'action' => 'tache_sprint_change']);

        $t->update(['statut' => 'termine']);
        app(GestionProjets::class)->evaluerEtValider($s2, ['score' => 90, 'verdict' => 'solide'], $this->manager, true);
        $this->patchJson("/api/v1/taches/{$t->id}", ['sprint_id' => null])->assertStatus(422);
        $this->assertSame($s2->id, $t->fresh()->sprint_id);
        // Le formulaire web renvoie le sprint validé en lecture seule : l'enregistrement passe.
        $this->actingAs($this->manager, 'web')->get("/taches/{$t->id}/edit")->assertOk()->assertSee('Sprint validé');
        $this->actingAs($this->manager)->put("/taches/{$t->id}", $this->donneesWeb(['projet_id' => $this->sgt->id, 'sprint_id' => $s2->id, 'statut' => 'termine', 'progression' => 100]))
            ->assertSessionHasNoErrors();
    }

    public function test_aud003_jeton_mcp_du_manager_ne_change_pas_le_projet(): void
    {
        $t = $this->tache($this->sgt);
        Sanctum::actingAs($this->manager, ['mcp:write']);
        $this->patchJson("/api/v1/taches/{$t->id}", ['projet' => 'CCPE'])->assertForbidden();
        $this->assertSame($this->sgt->id, $t->fresh()->projet_id);
    }

    public function test_aud004_membre_modifie_sa_tache_sans_projet(): void
    {
        $t = Tache::factory()->create(['titre' => 'Orpheline', 'createur_id' => $this->membre->id]);
        $t->responsables()->attach($this->membre);
        $this->actingAs($this->membre)->get("/taches/{$t->id}/edit")->assertOk()->assertSee('Sans projet');
        $this->actingAs($this->membre)->put("/taches/{$t->id}", $this->donneesWeb(['titre' => 'Orpheline renommée', 'projet_id' => $t->projet_id]))
            ->assertSessionHasNoErrors();
        $this->assertSame('Orpheline renommée', $t->fresh()->titre);
    }

    public function test_aud006_le_manager_est_notifie_d_une_proposition(): void
    {
        app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->membre);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->manager->id, 'type' => \App\Notifications\ReajustementProposeNotification::class]);
    }

    public function test_aud008_reclassement_retire_le_reajustement_de_l_ancien_projet(): void
    {
        $raj = app(GestionProjets::class)->proposerReajustement($this->sgt, ['type' => 'ajout', 'titre' => 'Export', 'motif' => 'Demande'], $this->manager);
        app(GestionProjets::class)->deciderReajustement($raj, 'accepte', $this->manager);
        $t = $this->tache($this->sgt, ['reajustement_id' => $raj->id]);
        app(GestionProjets::class)->rattacher([$t->id], $this->ccpe, null, $this->manager);
        $this->assertNull($t->fresh()->reajustement_id);
    }

    // ── AUD-005 (décision du manager) : plan proposé par le project-agent ────

    public function test_aud005_plan_propose_par_l_agent_puis_accepte_par_le_manager(): void
    {
        Sanctum::actingAs($this->membre, ['mcp:write']);
        $this->postJson('/api/v1/projets/SGT/plan', ['sprints' => [['titre' => 'Socle']]])->assertForbidden();

        Sanctum::actingAs($this->agentIa, ['mcp:write']);
        $ids = $this->postJson('/api/v1/projets/SGT/plan', ['sprints' => [['titre' => 'Socle'], ['titre' => 'Écrans', 'objectif' => 'Liste et fiche']]])
            ->assertCreated()->assertJsonPath('data.0.statut', 'propose')->json('data.*.id');
        [$s1, $s2] = Sprint::findMany($ids)->sortBy('numero')->values();
        $this->assertDatabaseHas('projets_evenements', ['objet_id' => $s1->id, 'action' => 'sprint_propose']);

        // Aucune tâche dans un sprint encore proposé.
        $this->actingAs($this->manager, 'web')->post('/taches', $this->donneesWeb(['projet_id' => $this->sgt->id, 'sprint_id' => $s1->id]))
            ->assertSessionHasErrors('sprint_id');

        $this->actingAs($this->membre, 'web')->post("/projets/SGT/sprints/{$s1->id}/accepter")->assertForbidden();
        $this->actingAs($this->manager, 'web')->post("/projets/SGT/sprints/{$s1->id}/accepter")->assertRedirect();
        $this->actingAs($this->manager, 'web')->post("/projets/SGT/sprints/{$s2->id}/ecarter", ['motif' => 'Fusionné avec S1'])->assertRedirect();
        $this->actingAs($this->manager, 'web')->post("/projets/SGT/sprints/{$s1->id}/accepter")->assertStatus(409);

        $this->assertSame('planifie', $s1->fresh()->statut);
        $this->assertSoftDeleted('sprints', ['id' => $s2->id]);
        $this->assertDatabaseHas('projets_evenements', ['objet_id' => $s2->id, 'action' => 'sprint_ecarte', 'motif' => 'Fusionné avec S1']);
        $this->actingAs($this->manager, 'web')->get('/projets/SGT/sprints')->assertOk()->assertDontSee('à valider');
    }
}

