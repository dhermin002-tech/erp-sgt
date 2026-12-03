<?php

namespace App\Http\Middleware;

use App\Models\Tache;
use App\Services\GardeCloture;
use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-R10-001 (contrôle T400, R7 retenu par le manager le 02/12/2026) — sur le canal de SESSION (web et PWA),
 * clôturer, archiver, supprimer une tâche PROVISOIRE ou lever son marquage exige un mot de passe confirmé
 * depuis moins de DELAI_SECONDES. Parade contre un agent qui piloterait le navigateur du manager.
 *
 * Mécanisme standard de Laravel (RequirePassword : clé de session auth.password_confirmed_at, route
 * password.confirm), appliqué seulement aux actions sensibles sur une tâche provisoire. Les tâches non
 * provisoires, les non-managers (refusés ensuite par GardeCloture) et les jetons personnels (APK, agents)
 * ne sont pas concernés ici.
 */
class ConfirmationProvisoire extends RequirePassword
{
    /** Délai court : une confirmation ne doit pas couvrir une session entière (défaut Laravel : 3 h). */
    public const DELAI_SECONDES = 600;

    public const MESSAGE = 'Confirmation du mot de passe requise pour cette action sur une tâche provisoire.';

    public function __construct(ResponseFactory $responseFactory, UrlGenerator $urlGenerator)
    {
        parent::__construct($responseFactory, $urlGenerator, self::DELAI_SECONDES);
    }

    public function handle($request, Closure $next, $redirectToRoute = null, $passwordTimeoutSeconds = null): Response
    {
        if (! $this->canalSessionManager($request)) {
            return $next($request);
        }

        $tache = $this->tache($request);
        if (! $this->actionSensible($request, $tache)) {
            return $next($request);
        }
        if ($request->hasSession() && ! $this->shouldConfirmPassword($request, self::DELAI_SECONDES - 1)) {
            return $next($request);
        }

        if ($request->hasSession()) {
            $retour = $request->is('api/*')
                ? url('/app/')
                : ($tache ? route('taches.show', $tache) : route('taches.index'));
            $request->session()->put('url.intended', $retour);
        }

        if ($request->is('api/*') || $request->expectsJson() || ! $request->hasSession()) {
            return response()->json(['message' => self::MESSAGE, 'confirmer' => route('password.confirm')], 423);
        }

        return redirect()->route('password.confirm');
    }

    private function canalSessionManager(Request $request): bool
    {
        $user = $request->user();
        if (! $user || ! $user->isManager() || $user->isAgentIa()) {
            return false;
        }
        $jeton = $user->currentAccessToken();

        return $jeton === null || $jeton instanceof TransientToken;
    }

    private function tache(Request $request): ?Tache
    {
        $tache = $request->route('tache');

        return $tache instanceof Tache ? $tache : ($tache ? Tache::find($tache) : null);
    }

    private function actionSensible(Request $request, ?Tache $tache): bool
    {
        $cloture = $request->input('statut') === 'termine';

        if ($request->routeIs('api.taches.synchroniser') && $request->input('type') !== 'statut') {
            return false;
        }

        // CP-A4 R5 : même règle que TacheObserver — une fois le marquage levé par le manager (provisoire_leve_le),
        // le marqueur resté dans le texte ne rend plus la tâche provisoire : pas de nouvelle confirmation.
        $marquageLeve = $tache?->provisoire_leve_le !== null;
        if ($cloture && ($request->boolean('provisoire')
            || (! $marquageLeve && GardeCloture::porteMarqueur(
                $this->texte($request->input('description', $tache?->description)),
                $this->texte($request->input('titre', $tache?->titre)),
            )))) {
            return true;
        }

        if (! $tache?->est_provisoire) {
            return false;
        }

        return $request->isMethod('DELETE')
            || $request->routeIs('taches.archiver', 'api.taches.archiver', 'taches.provisoire.lever', 'api.taches.provisoire.lever')
            || ($cloture && $tache->statut !== 'termine');
    }

    private function texte(mixed $valeur): string
    {
        return is_string($valeur) ? $valeur : '';
    }
}
