<?php

namespace Tests\Feature\Taches;

use App\Http\Middleware\ConfirmationProvisoire;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConfirmationProvisoireTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;
    private Tache $tache;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost']]);
        $this->manager = User::factory()->manager()->create();
        $this->tache = Tache::factory()->create([
            'projet_id' => $this->projetDeTest($this->manager)->id,
            'description' => '[PROVISOIRE-CAS-B] Tâche de recette',
            'statut' => 'en_cours',
        ]);
    }

    public static function actionsSensibles(): array
    {
        return [
            'statut' => ['PATCH', '/statut'],
            'archiver' => ['PATCH', '/archiver'],
            'supprimer' => ['DELETE', ''],
            'lever' => ['PATCH', '/provisoire/lever'],
            'modifier' => ['PATCH', ''],
            'creer' => ['POST', null],
        ];
    }

    #[DataProvider('actionsSensibles')]
    public function test_web_actions_sensibles_sans_confirmation_redirigent(string $method, ?string $suffix): void
    {
        $path = $suffix === null ? '/taches' : '/taches/'.$this->tache->id.$suffix;
        $this->actingAs($this->manager)->call($method, $path, $this->donnees($method, $suffix))
            ->assertRedirect(route('password.confirm'))
            ->assertSessionHas('url.intended', $suffix === null ? route('taches.index') : route('taches.show', $this->tache));
        $this->assertTacheInchangee();
    }

    #[DataProvider('actionsSensibles')]
    public function test_pwa_actions_sensibles_sans_confirmation_renvoient_423(string $method, ?string $suffix): void
    {
        $path = $suffix === null ? '/api/v1/taches' : '/api/v1/taches/'.$this->tache->id.$suffix;
        $this->actingAs($this->manager, 'web')->withHeader('Origin', 'http://localhost')->json($method, $path, $this->donnees($method, $suffix))
            ->assertStatus(423)
            ->assertJsonPath('message', ConfirmationProvisoire::MESSAGE)
            ->assertJsonPath('confirmer', route('password.confirm'));
        $this->assertTacheInchangee();
    }

    public function test_pwa_synchronisation_refusee_avant_ecriture_de_l_operation(): void
    {
        $this->actingAs($this->manager, 'web')->withHeader('Origin', 'http://localhost')->postJson('/api/v1/taches/'.$this->tache->id.'/synchroniser', [
            'type' => 'statut', 'avant' => 'en_cours', 'statut' => 'termine', 'operation' => 'recette-r7',
        ])->assertStatus(423);
        $this->assertDatabaseCount('actions_mobiles_synchronisees', 0);
        $this->assertTacheInchangee();
    }

    public static function misesAJourPartielles(): array
    {
        return [
            'web titre puis description' => [false, 'titre'],
            'web description puis titre' => [false, 'description'],
            'PWA titre puis description' => [true, 'titre'],
            'PWA description puis titre' => [true, 'description'],
        ];
    }

    #[DataProvider('misesAJourPartielles')]
    public function test_la_confirmation_utilise_les_champs_conserves(bool $pwa, string $premierChamp): void
    {
        $fragments = ['description' => 'STATUT :', 'titre' => 'PROVISOIRE'];
        $tache = Tache::factory()->create([
            $premierChamp => $fragments[$premierChamp],
            'projet_id' => $this->tache->projet_id,
            'statut' => 'en_cours',
        ]);
        $this->assertFalse((bool) $tache->est_provisoire);
        unset($fragments[$premierChamp]);
        $donnees = $fragments + ['statut' => 'termine'];

        $this->actingAs($this->manager, 'web');
        if ($pwa) {
            $this->withHeader('Origin', 'http://localhost')
                ->patchJson('/api/v1/taches/'.$tache->id, $donnees)
                ->assertStatus(423)->assertJsonPath('confirmer', route('password.confirm'));
        } else {
            $this->patch(route('taches.update', $tache), $donnees)->assertRedirect(route('password.confirm'));
        }
        $this->assertSame('en_cours', $tache->fresh()->statut);
        $this->assertFalse((bool) $tache->fresh()->est_provisoire);
    }

    public function test_confirmation_expire_apres_dix_minutes(): void
    {
        $this->actingAs($this->manager)->withSession(['auth.password_confirmed_at' => time() - 600])
            ->patch(route('taches.statut', $this->tache), ['statut' => 'termine'])
            ->assertRedirect(route('password.confirm'));
        $this->assertTacheInchangee();
    }

    public function test_page_et_confirmation_du_bon_mot_de_passe(): void
    {
        $fiche = route('taches.show', $this->tache);
        $this->actingAs($this->manager)->get(route('password.confirm'))->assertOk()
            ->assertSee('Confirmer votre mot de passe')->assertSee('10 minutes');
        $this->withSession(['url.intended' => $fiche])
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect($fiche)->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_confirmation_refuse_un_mauvais_mot_de_passe_et_limite_les_essais(): void
    {
        $this->actingAs($this->manager)->from(route('password.confirm'));
        for ($essai = 0; $essai < 6; $essai++) {
            $this->post(route('password.confirm.store'), ['password' => 'mot-de-passe-invalide'])
                ->assertSessionHasErrors(['password' => 'Mot de passe incorrect.'])
                ->assertSessionMissing('auth.password_confirmed_at');
        }
        $this->post(route('password.confirm.store'), ['password' => 'password'])->assertStatus(429)
            ->assertSee('Trop de tentatives. Patientez avant de réessayer.')
            ->assertSee('Délai avant une nouvelle tentative')
            ->assertSee(route('password.confirm'));
    }

    public static function actionsConfirmees(): array
    {
        return [
            'clôture' => ['PATCH', '/statut', ['statut' => 'termine'], ['statut' => 'termine']],
            'archivage' => ['PATCH', '/archiver', [], null],
            'suppression' => ['DELETE', '', [], null],
            'levée' => ['PATCH', '/provisoire/lever', [], ['est_provisoire' => false]],
        ];
    }

    #[DataProvider('actionsConfirmees')]
    public function test_web_avec_confirmation_recente_passe(string $method, string $suffix, array $donnees, ?array $attendu): void
    {
        $this->actingAs($this->manager)->withSession(['auth.password_confirmed_at' => time()])
            ->call($method, '/taches/'.$this->tache->id.$suffix, $donnees)
            ->assertSessionHasNoErrors();
        $tache = Tache::withTrashed()->findOrFail($this->tache->id);
        match ($suffix) {
            '/archiver' => $this->assertNotNull($tache->archived_at),
            '' => $this->assertSoftDeleted($tache),
            default => $this->assertDatabaseHas('taches', ['id' => $tache->id] + $attendu),
        };
    }

    public function test_tache_non_provisoire_inchangee(): void
    {
        $ordinaire = Tache::factory()->create(['projet_id' => $this->tache->projet_id, 'statut' => 'en_cours']);
        $reponse = $this->actingAs($this->manager)->patch(route('taches.statut', $ordinaire), ['statut' => 'termine']);
        $this->assertNotSame(route('password.confirm'), $reponse->headers->get('Location'));
        $this->assertSame('termine', $ordinaire->fresh()->statut);
    }

    /** CP-A4 R5 : marquage levé par le manager → le marqueur resté dans le texte ne redemande plus le mot de passe. */
    public function test_marquage_leve_ne_redemande_pas_la_confirmation(): void
    {
        $this->tache->forceFill([
            'est_provisoire' => false, 'provisoire_leve_le' => now(), 'provisoire_leve_par' => $this->manager->id,
        ])->save();
        $url = '/api/v1/taches/'.$this->tache->id;

        $this->actingAs($this->manager, 'web')->withHeader('Origin', 'http://localhost')
            ->postJson($url.'/synchroniser', ['type' => 'statut', 'avant' => 'en_cours', 'statut' => 'termine', 'operation' => 'recetter5'])
            ->assertNoContent();
        $this->assertSame('termine', $this->tache->fresh()->statut);

        $this->tache->update(['statut' => 'en_cours']);
        $this->patchJson($url.'/statut', ['statut' => 'termine'])->assertOk();
        $this->patch(route('taches.statut', $this->tache), ['statut' => 'en_cours']);
        $this->assertNotSame(route('password.confirm'), $this->patch(route('taches.statut', $this->tache), ['statut' => 'termine'])
            ->headers->get('Location'));
        $this->assertSame('termine', $this->tache->fresh()->statut);
    }

    /** CP-A4 R7 : la page 429 d'un visiteur non connecté (connexion limitée à 5 essais par minute) suit la charte. */
    public function test_page_429_invite_aux_couleurs_de_la_charte(): void
    {
        for ($essai = 0; $essai < 5; $essai++) {
            $this->post('/login', ['username' => 'inconnu', 'password' => 'mot-de-passe-invalide']);
        }
        $this->post('/login', ['username' => 'inconnu', 'password' => 'mot-de-passe-invalide'])->assertStatus(429)
            ->assertSee('Trop de tentatives. Patientez avant de réessayer.')
            ->assertSee('Délai avant une nouvelle tentative')
            ->assertSee('class="erreur-carte"', false)
            ->assertSee('class="erreur-429-retour"', false)
            ->assertSee(route('login'));
    }

    public function test_pwa_session_avec_confirmation_passe(): void
    {
        $this->actingAs($this->manager, 'web')->withHeader('Origin', 'http://localhost')
            ->withSession(['auth.password_confirmed_at' => time()])
            ->patchJson('/api/v1/taches/'.$this->tache->id.'/statut', ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $this->tache->fresh()->statut);
    }

    public function test_apk_jeton_mobile_non_concerne(): void
    {
        $this->actingAsJeton($this->manager, ['mobile']);
        $this->patchJson('/api/v1/taches/'.$this->tache->id.'/statut', ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $this->tache->fresh()->statut);
    }

    public function test_limite_confirmation_independante_des_autres_limites(): void
    {
        $this->actingAs($this->manager)->from(route('password.confirm'));
        for ($essai = 0; $essai < 6; $essai++) {
            $this->post(route('password.confirm.store'), ['password' => 'mot-de-passe-invalide'])->assertSessionHasErrors('password');
        }
        $this->post(route('password.confirm.store'), ['password' => 'password'])->assertStatus(429);

        $this->from(route('profil.index'))->patch(route('profil.updatePassword'), [
            'current_password' => 'mot-de-passe-invalide', 'password' => 'Nouveau-mdp-2026!', 'password_confirmation' => 'Nouveau-mdp-2026!',
        ])->assertStatus(302);
    }

    public function test_web_confirme_le_marqueur_et_la_cloture_dans_la_meme_demande(): void
    {
        $tache = Tache::factory()->create(['projet_id' => $this->tache->projet_id, 'statut' => 'en_cours']);
        $this->actingAs($this->manager)->put(route('taches.update', $tache), [
            'description' => '[PROVISOIRE-CAS-B] Recette', 'statut' => 'termine',
        ])->assertRedirect(route('password.confirm'))->assertSessionHas('url.intended', route('taches.show', $tache));
        $this->assertDatabaseHas('taches', ['id' => $tache->id, 'statut' => 'en_cours', 'est_provisoire' => false]);
    }

    public function test_pwa_confirme_le_marquage_et_la_cloture_dans_la_meme_demande(): void
    {
        $tache = Tache::factory()->create(['projet_id' => $this->tache->projet_id, 'statut' => 'en_cours']);
        $this->actingAs($this->manager, 'web')->withHeader('Origin', 'http://localhost')
            ->patchJson('/api/v1/taches/'.$tache->id, ['provisoire' => true, 'statut' => 'termine'])
            ->assertStatus(423)->assertJsonPath('confirmer', route('password.confirm'))
            ->assertSessionHas('url.intended', url('/app/'));
        $this->assertDatabaseHas('taches', ['id' => $tache->id, 'statut' => 'en_cours', 'est_provisoire' => false]);
    }

    public function test_ajax_demande_confirmation_et_revient_a_la_fiche(): void
    {
        $fiche = route('taches.show', $this->tache);
        $this->actingAs($this->manager)->get($fiche)->assertOk()
            ->assertSee("'Accept': 'application/json'", false)->assertSee('res.status === 423', false)
            ->assertSee('window.location.assign(confirmation.href)', false);
        $this->patchJson(route('taches.statut', $this->tache), ['statut' => 'termine'])
            ->assertStatus(423)->assertJsonPath('confirmer', route('password.confirm'))
            ->assertSessionHas('url.intended', $fiche);
        $this->assertTacheInchangee();
        $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect($fiche);
        $this->patchJson(route('taches.statut', $this->tache), ['statut' => 'termine'])->assertOk();
        $this->assertSame('termine', $this->tache->fresh()->statut);
    }

    public function test_erreur_de_confirmation_est_associee_au_champ(): void
    {
        $this->actingAs($this->manager);
        $this->from(route('password.confirm'))->post(route('password.confirm.store'), ['password' => 'invalide'])
            ->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="erreur-password"', false)
            ->assertSee('Mot de passe incorrect.');
    }

    private function donnees(string $method, ?string $suffix): array
    {
        return match (true) {
            $suffix === null => ['statut' => 'termine', 'provisoire' => true],
            $method === 'DELETE', $suffix === '/archiver', $suffix === '/provisoire/lever' => [],
            default => ['statut' => 'termine'],
        };
    }

    private function assertTacheInchangee(): void
    {
        $this->assertDatabaseCount('taches', 1);
        $this->assertDatabaseHas('taches', [
            'id' => $this->tache->id, 'statut' => 'en_cours', 'est_provisoire' => true,
            'deleted_at' => null, 'archived_at' => null,
        ]);
    }
}
