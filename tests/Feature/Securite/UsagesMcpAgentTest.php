<?php

namespace Tests\Feature\Securite;

use App\Models\Tache;
use App\Models\User;
use App\Services\GardeCloture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[\PHPUnit\Framework\Attributes\Group('cp-a1-d2')]
class UsagesMcpAgentTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE_CLOTURE = 'Clôture réservée au manager : aucun responsable de cette tâche n’est un agent IA.';

    private User $manager;
    private User $service;
    private User $agent;
    private Tache $tache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create();
        $this->service = User::factory()->create([
            'username' => 'agent.claude-compte1', 'agent_code' => 'claude-compte1',
            'type_compte' => 'agent_ia', 'nom' => 'Claude compte 1', 'prenom' => '',
        ]);
        $this->agent = User::factory()->create(['agent_code' => 'dev-agent', 'type_compte' => 'agent_ia']);
        $this->tache = Tache::factory()->create([
            'createur_id' => $this->manager->id, 'projet_id' => $this->projetDeTest($this->manager)->id, 'statut' => 'en_cours',
        ]);
        $this->tache->responsables()->attach($this->manager);
    }

    private function authentifier(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushHeaders();

        return $this->withToken($user->createToken('recette', ['mcp:read', 'mcp:write'])->plainTextToken);
    }

    public function test_agent_ne_peut_pas_cloturer_une_tache_aux_responsables_humains(): void
    {
        $this->authentifier($this->service)
            ->patchJson($this->urlTache('/statut'), ['statut' => 'termine'])
            ->assertForbidden()->assertJsonPath('message', self::MESSAGE_CLOTURE);
        $this->patchJson($this->urlTache(), ['statut' => 'termine'])
            ->assertForbidden()->assertJsonPath('message', self::MESSAGE_CLOTURE);
        $this->assertSame('en_cours', $this->tache->fresh()->statut);

        $this->authentifier($this->manager)->patchJson($this->urlTache('/statut'), ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $this->tache->fresh()->statut);
    }

    public function test_agent_ne_peut_pas_sattribuer_une_tache_aux_responsables_humains(): void
    {
        $this->authentifier($this->service)
            ->patchJson($this->urlTache(), ['responsables_codes' => ['dev-agent']])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->patchJson($this->urlTache(), ['responsables_codes' => ['dev-agent'], 'statut' => 'termine'])
            ->assertForbidden()->assertJsonPath('message', self::MESSAGE_CLOTURE);
        $this->assertSame([$this->manager->id], $this->tache->responsables()->pluck('users.id')->all());
        $this->assertSame('en_cours', $this->tache->fresh()->statut);

        $humain = User::factory()->create(['role' => 'technicien', 'type_compte' => 'humain']);
        $this->patchJson($this->urlTache(), ['responsables' => [$this->manager->id, $humain->id]])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
    }

    public function test_modification_par_service_exige_un_agent_qui_reste_responsable(): void
    {
        $this->authentifier($this->service)
            ->patchJson($this->urlTache(), ['titre' => 'Titre modifié'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->patchJson($this->urlTache('/statut'), ['statut' => 'en_arret'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->patchJson($this->urlTache('/progression'), ['progression' => 40])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->postJson($this->urlTache('/sous-taches'), ['titre' => 'Sous-tâche'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);

        $this->tache->responsables()->attach($this->agent);
        $this->patchJson($this->urlTache(), ['titre' => 'Titre modifié'])->assertOk();
        $this->assertSame('Titre modifié', $this->tache->fresh()->titre);
        foreach ([null, [], [$this->manager->id]] as $responsables) {
            $this->patchJson($this->urlTache(), ['titre' => 'Autre titre', 'responsables' => $responsables])
                ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_DERNIER_AGENT);
        }
        $this->assertSame('Titre modifié', $this->tache->fresh()->titre);
        $this->assertTrue($this->tache->responsables()->whereKey($this->agent->id)->exists());
    }

    public function test_synchronisation_de_progression_par_service_exige_un_responsable_ia(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->service, ['mobile']);
        $donnees = ['type' => 'progression', 'avant' => $this->tache->progression, 'progression' => 40];
        $this->postJson($this->urlTache('/synchroniser'), $donnees)
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);

        $this->tache->responsables()->attach($this->agent);
        $this->postJson($this->urlTache('/synchroniser'), $donnees)->assertNoContent();
        $this->assertEquals(40, $this->tache->fresh()->progression);
    }

    public function test_regression_escalade_avec_un_jeton_de_service(): void
    {
        $this->tache->forceFill(['est_provisoire' => true])->save();
        $this->authentifier($this->service)->postJson('/api/v1/gestion/membres', [
            'nom' => 'Escalade', 'prenom' => 'Test', 'username' => 'escalade', 'password' => 'MotDePasse-2026!',
            'password_confirmation' => 'MotDePasse-2026!', 'role' => 'manager',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'escalade']);

        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->postJson('/api/v1/auth/token', ['username' => 'escalade', 'password' => 'MotDePasse-2026!', 'client' => 'mobile'])
            ->assertStatus(422);
        $this->assertSame(0, \Laravel\Sanctum\PersonalAccessToken::whereJsonContains('abilities', 'mobile')->count());

        $this->authentifier($this->service)->patchJson($this->urlTache('/statut'), ['statut' => 'termine'])->assertForbidden();
        $this->assertDatabaseHas('taches', ['id' => $this->tache->id, 'statut' => 'en_cours', 'est_provisoire' => true]);
    }

    public static function clotures(): array
    {
        return [
            'clôture de Claude par statut' => ['claude-compte1', '/statut'],
            'clôture de Claude par modification' => ['claude-compte1', ''],
            'clôture de Codex' => ['codex', '/statut'],
        ];
    }

    #[DataProvider('clotures')]
    public function test_agent_cloture_une_tache_ordinaire_confiee_a_un_agent(string $code, string $suffixe): void
    {
        if ($code === 'codex') {
            $this->service->update(['agent_code' => 'codex', 'username' => 'agent.codex']);
        }
        $this->tache->responsables()->attach($this->agent);
        $this->authentifier($this->service)
            ->patchJson($this->urlTache($suffixe), ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $this->tache->fresh()->statut);
    }

    public static function actionsInterditesSurProvisoire(): array
    {
        return [
            'statut' => ['PATCH', '/statut', ['statut' => 'termine']],
            'modification' => ['PATCH', '', ['statut' => 'termine']],
            'archivage' => ['PATCH', '/archiver', []],
            'suppression' => ['DELETE', '', []],
        ];
    }

    #[DataProvider('actionsInterditesSurProvisoire')]
    public function test_agent_ne_peut_pas_cloturer_une_tache_provisoire(
        string $methode, string $suffixe, array $donnees
    ): void {
        $this->tache->forceFill(['est_provisoire' => true])->save();
        $this->tache->responsables()->attach($this->agent);
        $this->authentifier($this->service)->json($methode, $this->urlTache($suffixe), $donnees)
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE);
        $this->assertDatabaseHas('taches', [
            'id' => $this->tache->id, 'statut' => 'en_cours', 'est_provisoire' => true,
            'deleted_at' => null, 'archived_at' => null,
        ]);
    }

    public static function routesProtegees(): array
    {
        return [
            'création de membre' => ['POST', '/gestion/membres'],
            'changement de rôle' => ['PATCH', '/gestion/membres/{manager}'],
            'sync mobile' => ['POST', '/taches/{tache}/synchroniser'],
            'levée' => ['PATCH', '/taches/{tache}/provisoire/lever'],
            'mot de passe mobile' => ['PATCH', '/profil/password'],
            'profil mobile' => ['PATCH', '/profil/infos'],
            'supervision mobile' => ['GET', '/gestion/agents/taches'],
            'notifications push' => ['POST', '/push/appareils'],
        ];
    }

    #[DataProvider('routesProtegees')]
    public function test_les_routes_de_gestion_et_mobiles_refusent_les_comptes_mcp(string $methode, string $path): void
    {
        $this->authentifier($this->service)
            ->json($methode, '/api/v1'.strtr($path, [
                '{manager}' => (string) $this->manager->id, '{tache}' => (string) $this->tache->id,
            ]))->assertForbidden();
        $this->assertDatabaseCount('users', 3);
        $this->assertSame('manager', $this->manager->fresh()->role);
    }

    public static function lectures(): array
    {
        return [
            'lister_taches' => ['/taches'],
            'kpis_dashboard' => ['/dashboard/kpis'],
            'lister_membres' => ['/membres'],
            'lister_agents' => ['/agents'],
            'lister_sites' => ['/sites'],
            'lister_sous_taches' => ['/taches/{tache}/sous-taches'],
            'lister_commentaires' => ['/taches/{tache}/commentaires'],
            'analyse_taches' => ['/analyse/synthese'],
            'detail_tache' => ['/taches/{tache}'],
            'rapport_projets' => ['/projets'],
            'rapport_projet' => ['/projets/TEST'],
            'lister_projets' => ['/projets/ouverts'],
            'lister_sprints' => ['/projets/TEST/sprints'],
            'lister_reajustements' => ['/projets/TEST/reajustements'],
            'lister_ordres' => ['/ordres-ia'],
        ];
    }

    #[DataProvider('lectures')]
    public function test_lecture_mcp_conserve_le_contenu_accessible_au_manager(string $path): void
    {
        $url = '/api/v1'.str_replace('{tache}', (string) $this->tache->id, $path);
        $this->tache->commentaires()->create(['user_id' => $this->manager->id, 'contenu' => 'Commentaire de recette']);
        $this->tache->sousTaches()->create(['titre' => 'Sous-tâche de lecture', 'ordre' => 1]);
        \App\Models\Site::factory()->create(['actif' => true]);
        \App\Models\OrdreIa::create([
            'tache_id' => $this->tache->id, 'cible' => 'tout_agent', 'projet_dossier' => array_key_first(config('ordres_ia.projets')),
            'consigne' => 'Recette', 'emis_par' => $this->manager->id,
        ]);
        $projet = \App\Models\Projet::findOrFail($this->tache->projet_id);
        $projet->sprints()->forceCreate(['numero' => 1, 'titre' => 'Sprint de lecture']);
        $projet->reajustements()->forceCreate([
            'numero' => 1, 'reference' => 'RAJ-TEST-001', 'type' => 'ajout', 'titre' => 'Réajustement de lecture',
            'motif' => 'Recette', 'propose_par' => $this->manager->id,
        ]);
        \App\Models\RevueDoyen::forceCreate([
            'projet_id' => $projet->id, 'tache_id' => $this->tache->id, 'auteur_id' => $this->manager->id,
            'doyen_code' => 'le-doyen-project-kt', 'domaine' => 'gestion-projet', 'verdict' => array_values(config('projets.verdicts'))[0],
            'contenu' => 'Revue de lecture', 'revue_le' => now(),
        ]);
        $attendu = $this->authentifier($this->manager)->getJson($url)->assertOk()->json();
        $reponse = $this->authentifier($this->service)->getJson($url)->assertOk()->json();
        // Un 200 avec une liste vide serait un échec : le contenu doit être celui que voit le manager.
        $this->assertNotEmpty($reponse['data'] ?? $reponse);
        $this->assertSame($attendu['data'] ?? $attendu, $reponse['data'] ?? $reponse);
    }

    public static function ecritures(): array
    {
        return [
            'creer_tache' => ['POST', '/taches', 201, ['titre' => 'Tâche MCP de recette', 'projet' => 'TEST', 'responsables' => ['{agent}']]],
            'changer_statut' => ['PATCH', '/taches/{tache}/statut', 200, ['statut' => 'termine']],
            'supprimer_tache' => ['DELETE', '/taches/{tache}', 200, []],
            'creer_sous_tache' => ['POST', '/taches/{tache}/sous-taches', 201, ['titre' => 'Recette']],
            'toggle_sous_tache' => ['PATCH', '/sous-taches/{sousTache}/toggle', 200, []],
            'maj_progression' => ['PATCH', '/taches/{tache}/progression', 200, ['progression' => 25]],
            'session_start' => ['POST', '/sessions/start', 201, ['projet' => 'TEST']],
            'session_end' => ['POST', '/sessions/end', 200, ['resume' => ['bilan' => 'Recette']]],
            'publier_rapport' => ['POST', '/rapports-agents', 201, ['projet' => 'TEST-CP-A1', 'type' => 'session', 'titre' => 'Recette', 'contenu' => 'Compte rendu synthétique.']],
            'modifier_tache' => ['PATCH', '/taches/{tache}', 200, ['statut' => 'termine']],
            'prendre_ordre' => ['POST', '/ordres-ia/{ordre}/prendre', 200, ['session_id' => 'recette']],
            'rendre_compte' => ['POST', '/ordres-ia/{ordre}/rendre-compte', 200, ['session_id' => 'recette', 'statut' => 'fait', 'compte_rendu' => 'Recette terminée.']],
            'emettre_ordre' => ['POST', '/ordres-ia', 201, ['tache_id' => '{tache}', 'cible' => 'tout_agent', 'projet_dossier' => '{dossier}', 'consigne' => 'Vérifier le rapport de recette.']],
            'commenter_tache' => ['POST', '/taches/{tache}/commentaires', 201, ['contenu' => 'Commentaire de recette.']],
            'publier_revue_doyen' => ['POST', '/projets/TEST/revues', 201, ['doyen_code' => 'doyen-test', 'domaine' => 'recette', 'verdict' => '{verdict}']],
            'signaler_point_attention' => ['POST', '/projets/TEST/points-attention', 201, ['gravite' => '{gravite}', 'libelle' => 'Point de recette']],
            'lever_point_attention' => ['PATCH', '/points-attention/{point}/lever', 200, ['motif_levee' => 'Résolu']],
            'ajouter_note_projet' => ['POST', '/projets/TEST/notes', 201, ['contenu' => 'Note de recette']],
            'proposer_plan' => ['POST', '/projets/TEST/plan', 201, ['sprints' => [['titre' => 'Sprint de recette']]]],
            'proposer_reajustement' => ['POST', '/projets/TEST/reajustements', 201, ['type' => 'ajout', 'titre' => 'Recette', 'motif' => 'Besoin de recette']],
        ];
    }

    #[DataProvider('ecritures')]
    public function test_ecriture_mcp_conserve_le_parcours(string $methode, string $url, int $statut, array $donnees): void
    {
        $this->tache->responsables()->attach($this->agent);
        $this->authentifier($this->service);
        $dossier = array_key_first(config('ordres_ia.projets'));
        $valeurs = [
            '{tache}' => $this->tache->id, '{agent}' => $this->agent->id, '{dossier}' => $dossier,
            '{verdict}' => array_values(config('projets.verdicts'))[0], '{gravite}' => array_values(config('projets.gravites'))[0],
        ];
        if (str_contains($url, '{sousTache}')) {
            $valeurs['{sousTache}'] = $this->postJson($this->urlTache('/sous-taches'), ['titre' => 'Recette'])
                ->assertCreated()->json('data.id');
        }
        if (str_contains($url, '{ordre}')) {
            $ordre = $this->postJson('/api/v1/ordres-ia', [
                'tache_id' => $this->tache->id, 'cible' => 'tout_agent', 'projet_dossier' => $dossier, 'consigne' => 'Recette.',
            ])->assertCreated()->json('data.id');
            $valeurs['{ordre}'] = $ordre;
            if (str_ends_with($url, '/rendre-compte')) {
                $this->postJson("/api/v1/ordres-ia/$ordre/prendre", ['session_id' => 'recette'])->assertOk();
            }
        }
        if (str_contains($url, '{point}')) {
            $valeurs['{point}'] = $this->postJson('/api/v1/projets/TEST/points-attention', [
                'gravite' => $valeurs['{gravite}'], 'libelle' => 'Point à lever',
            ])->assertCreated()->json('data.id');
        }
        if ($url === '/sessions/end') {
            $this->postJson('/api/v1/sessions/start', ['projet' => 'TEST'])->assertCreated();
        }
        array_walk_recursive($donnees, static function (&$valeur) use ($valeurs): void {
            $valeur = is_string($valeur) ? ($valeurs[$valeur] ?? $valeur) : $valeur;
        });

        $this->json($methode, '/api/v1'.strtr($url, $valeurs), $donnees)->assertStatus($statut);
    }

    public function test_creation_terminee_exige_un_responsable_ia(): void
    {
        $donnees = ['titre' => 'Tâche terminée de recette', 'projet' => 'TEST', 'statut' => 'termine'];
        $this->authentifier($this->service)->postJson('/api/v1/taches', $donnees + ['responsables' => [$this->manager->id]])
            ->assertForbidden();
        $this->postJson('/api/v1/taches', $donnees + ['responsables' => [$this->agent->id]])->assertCreated();
        $this->assertDatabaseHas('taches', ['titre' => $donnees['titre'], 'statut' => 'termine', 'createur_id' => $this->service->id]);
    }

    public function test_agent_ne_supprime_pas_le_commentaire_dun_autre_auteur(): void
    {
        $commentaire = $this->tache->commentaires()->create(['user_id' => $this->manager->id, 'contenu' => 'Trace du manager']);
        $this->authentifier($this->service)->deleteJson('/api/v1/commentaires/'.$commentaire->id)->assertForbidden();
        $this->assertModelExists($commentaire);
    }

    public function test_ajout_du_marqueur_sur_une_tache_terminee_reste_refuse(): void
    {
        $this->tache->update(['statut' => 'termine']);
        $this->authentifier($this->service)->patchJson($this->urlTache(), ['description' => '[PROVISOIRE-CAS-B]'])
            ->assertForbidden();
        $this->assertFalse($this->tache->fresh()->est_provisoire);
    }

    public function test_compte_de_service_ne_recoit_pas_de_jeton_mobile(): void
    {
        $identifiants = ['username' => $this->service->username, 'password' => 'password', 'client' => 'mobile'];
        $this->postJson('/api/v1/auth/token', $identifiants)->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->postJson('/mobile/session', $identifiants)->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_ecritures_tracees_au_nom_du_compte_de_service(): void
    {
        $this->authentifier($this->service);
        $id = $this->postJson('/api/v1/taches', [
            'titre' => 'Traçabilité', 'projet_id' => $this->tache->projet_id, 'responsables' => [$this->agent->id],
        ])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/taches/$id/commentaires", ['contenu' => 'Trace agente'])->assertCreated();
        $this->patchJson("/api/v1/taches/$id/statut", ['statut' => 'termine'])->assertOk();
        $this->assertDatabaseHas('taches', ['id' => $id, 'createur_id' => $this->service->id]);
        $this->assertDatabaseHas('commentaires', ['tache_id' => $id, 'user_id' => $this->service->id, 'contenu' => 'Trace agente']);
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->actingAs($this->manager, 'web')->get(route('taches.show', $id))
            ->assertOk()->assertSee('Claude compte 1');
    }

    public function test_archivage_par_un_compte_de_service_exige_un_responsable_agent_ia(): void
    {
        $this->authentifier($this->service)->patchJson($this->urlTache('/archiver'))
            ->assertForbidden();
        $this->assertNull($this->tache->fresh()->archived_at);

        $this->tache->responsables()->attach($this->agent);
        $this->patchJson($this->urlTache('/archiver'))->assertNoContent();
        $this->assertNotNull($this->tache->fresh()->archived_at);
    }

    public function test_suppression_par_un_compte_de_service_exige_un_responsable_agent_ia(): void
    {
        $this->authentifier($this->service)->deleteJson($this->urlTache())
            ->assertForbidden();
        $this->assertNotSoftDeleted($this->tache);

        $this->tache->responsables()->attach($this->agent);
        $this->deleteJson($this->urlTache())->assertOk();
        $this->assertSoftDeleted($this->tache);
    }

    /** CP-A4 R1 (décision du manager du 03/12) : la règle vaut pour tout agent IA, pas seulement les comptes de service. */
    public function test_agent_ordinaire_ne_modifie_pas_une_tache_humaine_quil_a_creee(): void
    {
        $tache = Tache::factory()->create([
            'createur_id' => $this->agent->id, 'projet_id' => $this->tache->projet_id, 'statut' => 'en_cours', 'titre' => 'Tâche humaine',
        ]);
        $tache->responsables()->attach($this->manager);
        $this->authentifierAvec($this->agent, ['taches:create', 'taches:update', 'taches:read', 'rapports:create']);
        $url = '/api/v1/taches/'.$tache->id;

        $this->patchJson($url.'/statut', ['statut' => 'en_arret'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->patchJson($url, ['titre' => 'Titre réécrit'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->patchJson($url.'/progression', ['progression' => 60])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->postJson($url.'/commentaires', ['contenu' => 'Note agent'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_ECRITURE);
        $this->assertDatabaseHas('taches', ['id' => $tache->id, 'statut' => 'en_cours', 'titre' => 'Tâche humaine']);

        // Non-régression : sur une tâche dont il est responsable, l'agent travaille normalement.
        $tache->responsables()->attach($this->agent);
        $this->patchJson($url.'/statut', ['statut' => 'en_arret'])->assertOk();
        $this->patchJson($url, ['titre' => 'Titre réécrit'])->assertOk();
        $this->postJson($url.'/commentaires', ['contenu' => 'Note agent'])->assertCreated();
        $this->patchJson($url, ['responsables' => [$this->manager->id]])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_DERNIER_AGENT);
        $this->assertTrue($tache->responsables()->whereKey($this->agent->id)->exists());
    }

    /** CP-A4 R2 : un compte de service ne se compte jamais lui-même comme « agent responsable ». */
    public function test_compte_de_service_ne_se_compte_pas_comme_agent_responsable(): void
    {
        $this->tache->responsables()->attach($this->agent);
        $this->authentifier($this->service)
            ->patchJson($this->urlTache(), ['responsables' => [$this->service->id]])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_DERNIER_AGENT);
        $this->patchJson($this->urlTache(), ['responsables_codes' => ['claude-compte1']])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_DERNIER_AGENT);
        $this->assertTrue($this->tache->responsables()->whereKey($this->agent->id)->exists());
        $this->assertFalse($this->tache->responsables()->whereKey($this->service->id)->exists());

        // Tâche dont le seul « agent » responsable est le compte de service lui-même : traitée comme humaine.
        $this->tache->responsables()->sync([$this->manager->id, $this->service->id]);
        $this->patchJson($this->urlTache(), ['titre' => 'Titre réécrit'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_MODIFICATION);
        $this->patchJson($this->urlTache('/statut'), ['statut' => 'termine'])
            ->assertForbidden()->assertJsonPath('message', self::MESSAGE_CLOTURE);
        $this->postJson('/api/v1/taches', [
            'titre' => 'Clôturée sans agent', 'projet' => 'TEST', 'statut' => 'termine', 'responsables' => [$this->service->id],
        ])->assertForbidden();
        $this->assertSame('en_cours', $this->tache->fresh()->statut);
    }

    /** CP-A4 R3 : commentaires et rapports suivent la même règle que la synchronisation mobile. */
    public function test_commentaire_et_rapport_dun_compte_de_service_refuses_sur_tache_humaine(): void
    {
        $this->authentifier($this->service)
            ->postJson($this->urlTache('/commentaires'), ['contenu' => 'Commentaire agent'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_ECRITURE);
        $this->postJson($this->urlTache('/rapports'), ['contenu' => 'Rapport agent'])
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_ECRITURE);
        $this->assertDatabaseMissing('commentaires', ['tache_id' => $this->tache->id, 'user_id' => $this->service->id]);
        $this->assertDatabaseMissing('rapports', ['tache_id' => $this->tache->id, 'user_id' => $this->service->id]);

        $this->tache->responsables()->attach($this->agent);
        $this->postJson($this->urlTache('/commentaires'), ['contenu' => 'Commentaire agent'])->assertCreated();
        $this->postJson($this->urlTache('/rapports'), ['contenu' => 'Rapport agent'])->assertCreated();

        // Le manager humain n'est pas concerné par la règle.
        $tacheHumaine = Tache::factory()->create(['createur_id' => $this->manager->id, 'projet_id' => $this->tache->projet_id]);
        $tacheHumaine->responsables()->attach($this->manager);
        $this->authentifierAvec($this->manager, ['mobile'])
            ->postJson('/api/v1/taches/'.$tacheHumaine->id.'/commentaires', ['contenu' => 'Commentaire du manager'])
            ->assertCreated();
    }

    /** CP-A4 (G2) : un compte de service ne s'adresse pas d'ordre sur une tâche humaine ; ceux du manager restent exécutables. */
    public function test_ordre_auto_adresse_refuse_sur_tache_humaine(): void
    {
        $dossier = array_key_first(config('ordres_ia.projets'));
        $ordre = ['tache_id' => $this->tache->id, 'cible' => 'tout_agent', 'projet_dossier' => $dossier, 'consigne' => 'Recette.'];

        $this->authentifier($this->service)->postJson('/api/v1/ordres-ia', $ordre)
            ->assertForbidden()->assertJsonPath('message', GardeCloture::MESSAGE_ECRITURE);
        $this->assertDatabaseCount('ordres_ia', 0);

        $id = $this->authentifierAvec($this->manager, ['mobile'])->postJson('/api/v1/ordres-ia', $ordre)
            ->assertCreated()->json('data.id');
        $this->authentifier($this->service)->postJson("/api/v1/ordres-ia/$id/prendre", ['session_id' => 'recette'])->assertOk();
        $this->postJson("/api/v1/ordres-ia/$id/rendre-compte", [
            'session_id' => 'recette', 'statut' => 'fait', 'compte_rendu' => 'Ordre du manager exécuté.',
        ])->assertOk();
        $this->assertDatabaseHas('commentaires', ['tache_id' => $this->tache->id, 'user_id' => $this->service->id]);
    }

    private function authentifierAvec(User $user, array $capacites): self
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushHeaders();

        return $this->withToken($user->createToken('recette', $capacites)->plainTextToken);
    }

    private function urlTache(string $suffixe = ''): string
    {
        return '/api/v1/taches/'.$this->tache->id.$suffixe;
    }
}
