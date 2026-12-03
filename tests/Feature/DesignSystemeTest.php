<?php

namespace Tests\Feature;

use App\Models\SessionAgent;
use App\Models\Site;
use App\Models\Tache;
use App\Models\User;
use App\Notifications\TacheCreeeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Non-régression des constats du contrôle design DESIGN-3011 (SGT #391).
 */
class DesignSystemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_cartes_mobiles_du_rapport_general_ont_les_bonnes_etiquettes(): void
    {
        $manager = User::factory()->manager()->create();
        $site = Site::factory()->create(['nom' => 'Site Alpha Témoin']);
        $tache = Tache::factory()->create(['createur_id' => $manager->id, 'site_id' => $site->id, 'statut' => 'en_cours']);
        $tache->responsables()->attach($manager);

        $html = $this->actingAs($manager)->get('/rapports')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-label="Site">\s*Site Alpha Témoin\s*</u', $html);
        $this->assertMatchesRegularExpression('/data-label="Responsables">[^<]*' . preg_quote(e($manager->nom_complet), '/') . '/u', $html);
    }

    public function test_duree_de_session_arrondie_et_au_format_francais(): void
    {
        $agent = User::factory()->create(['type_compte' => 'agent_ia', 'agent_code' => 'qa-agent']);
        $debut = now()->subHours(3);

        $courte = new SessionAgent(['user_id' => $agent->id, 'demarree_a' => $debut, 'terminee_a' => $debut->copy()->addSeconds(145)]);
        $longue = new SessionAgent(['user_id' => $agent->id, 'demarree_a' => $debut, 'terminee_a' => $debut->copy()->addMinutes(1002)]);
        $ronde  = new SessionAgent(['user_id' => $agent->id, 'demarree_a' => $debut, 'terminee_a' => $debut->copy()->addHours(2)]);

        $this->assertSame('2 min', $courte->duree);
        $this->assertSame('16 h 42', $longue->duree);
        $this->assertSame('2 h', $ronde->duree);
    }

    public function test_une_personne_garde_la_meme_couleur_d_avatar(): void
    {
        $humain = User::factory()->create();
        $agent = User::factory()->create(['type_compte' => 'agent_ia', 'agent_code' => 'dev-agent', 'agent_couleur' => '#0E7490']);

        $this->assertSame(User::PALETTE_AVATAR[$humain->id % count(User::PALETTE_AVATAR)], $humain->couleur_avatar);
        $this->assertSame($humain->couleur_avatar, User::find($humain->id)->couleur_avatar);
        $this->assertSame('#0E7490', $agent->couleur_avatar);
    }

    public function test_meme_couleur_d_avatar_dans_les_pages_taches_et_rapport(): void
    {
        $manager = User::factory()->manager()->create();
        $collegue = User::factory()->create(['prenom' => 'Audrey', 'nom' => 'Sango']);
        $tache = Tache::factory()->create(['createur_id' => $manager->id, 'statut' => 'en_cours']);
        $tache->responsables()->attach($collegue);

        $couleur = $collegue->couleur_avatar;
        $autres = array_diff(User::PALETTE_AVATAR, [$couleur]);
        foreach (['/taches', '/rapports', "/taches/{$tache->id}"] as $page) {
            $html = $this->actingAs($manager)->get($page)->assertOk()->getContent();
            $this->assertStringContainsString($couleur, $html, "Couleur de {$collegue->nom_complet} absente de {$page}");
        }
        $this->assertSame('AS', $collegue->initiales);
        $agent = User::factory()->create(['type_compte' => 'agent_ia', 'agent_code' => 'dev-agent', 'prenom' => '', 'nom' => 'DevAgent KT']);
        $this->assertSame('D', $agent->initiales);
        $this->assertNotEmpty($autres);
    }

    public function test_notification_de_creation_sans_emoji(): void
    {
        $agent = User::factory()->create(['type_compte' => 'agent_ia', 'agent_code' => 'dev-agent', 'nom' => 'DevAgent', 'prenom' => '']);
        $tache = Tache::factory()->create(['createur_id' => $agent->id]);

        $message = (new TacheCreeeNotification($tache, $agent))->toArray($agent)['message'];

        $this->assertStringNotContainsString('🤖', $message);
        $this->assertStringContainsString("l'agent IA", $message);
    }

    public function test_priorite_a_une_forme_distincte_du_statut(): void
    {
        $html = view('partials.badge_priorite', ['priorite' => 'normale'])->render();

        $this->assertStringContainsString('class="kt-prio"', $html);
        $this->assertStringNotContainsString('kt-status', $html);
        $this->assertStringContainsString('Normale', $html);
    }
}
