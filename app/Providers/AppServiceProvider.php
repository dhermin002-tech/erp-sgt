<?php

namespace App\Providers;

use App\Models\ActionSuivi;
use App\Models\Commentaire;
use App\Models\OrdreIa;
use App\Models\Projet;
use App\Models\Rapport;
use App\Models\Reajustement;
use App\Models\SousTache;
use App\Models\Sprint;
use App\Models\Tache;
use App\Services\SynchroMobile;
use App\Services\TransportPush;
use Illuminate\Notifications\DatabaseNotification;
use App\Services\TransportPushHttp;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TransportPush::class, TransportPushHttp::class);
        $this->app->singleton(SynchroMobile::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // DESIGN-3011 : pagination à la charte SGT sur toutes les listes.
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.sgt');

        View::composer('layouts.app', function (\Illuminate\View\View $vue): void {
            if (auth()->user()?->isManager()) {
                $vue->with('ordresEnAttente', OrdreIa::query()->where('statut', 'a_executer')->whereHas('tache')->count());
                $vue->with('rajADecider', Reajustement::where('statut', 'propose')->count());
            }
        });

        $this->synchroMobile();

        // PROJETS-001 (sécurité S3/E5) : curseur mobile interrogé toutes les 20 s, compteur propre,
        // par utilisateur et jamais par IP (CGNAT des opérateurs gabonais).
        RateLimiter::for('synchro', fn (Request $request) => Limit::perMinute(20)->by('synchro:'.$request->user()?->id));
        // G2 C2 : chaque limiteur a sa propre clé (avant : throttle:60,1 et 30,1 partageaient sha1(user_id)).
        RateLimiter::for('api-sgt', fn (Request $request) => Limit::perMinute(60)->by('api:'.($request->user()?->id ?? $request->ip())));
        RateLimiter::for('api-projets-ecriture', fn (Request $request) => Limit::perMinute(30)->by('projets-ecriture:'.$request->user()?->id));

        RateLimiter::for('oauth-sgt', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('emission-jeton', function (Request $request) {
            $username = $request->input('username');
            $identifiant = is_string($username) ? Str::lower(trim($username)) : '';

            return Limit::perMinute(5)->by(hash('sha256', $request->ip().'|'.$identifiant));
        });

        RateLimiter::for('mot-de-passe-mobile', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$request->user()->id),
            Limit::perHour(20)->by('heure:'.$request->user()->id),
        ]);

        RateLimiter::for('mot-de-passe-web', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$request->user()->id),
            Limit::perHour(20)->by('heure:'.$request->user()->id),
        ]);

        PersonalAccessToken::created(fn (PersonalAccessToken $jeton) => Log::info(
            'Jeton Sanctum émis.',
            ['jeton_id' => $jeton->getKey(), 'compte_id' => $jeton->tokenable_id],
        ));
        PersonalAccessToken::deleted(fn (PersonalAccessToken $jeton) => Log::info(
            'Jeton Sanctum révoqué.',
            ['jeton_id' => $jeton->getKey(), 'compte_id' => $jeton->tokenable_id],
        ));
    }

    /** PROJETS-001 : toute écriture qui touche une tâche ou un projet augmente la version mobile des personnes concernées. */
    private function synchroMobile(): void
    {
        $synchro = fn (): SynchroMobile => app(SynchroMobile::class);
        foreach ([SousTache::class, Commentaire::class, Rapport::class, ActionSuivi::class] as $modele) {
            $toucher = function ($objet) use ($synchro): void {
                if ($objet->tache_id && ($tache = Tache::withTrashed()->find($objet->tache_id))) {
                    $synchro()->toucherTache($tache);
                }
            };
            $modele::saved($toucher);
            $modele::deleted($toucher);
        }
        foreach ([Sprint::class, Reajustement::class] as $modele) {
            $toucher = function ($objet) use ($synchro): void {
                if ($objet->projet) {
                    $synchro()->toucherProjet($objet->projet);
                }
            };
            $modele::saved($toucher);
            $modele::deleted($toucher);
        }
        Projet::saved(fn (Projet $projet) => $synchro()->toucherProjet($projet));
        DatabaseNotification::created(fn (DatabaseNotification $n) => $synchro()->toucher([$n->notifiable_id]));
    }
}
