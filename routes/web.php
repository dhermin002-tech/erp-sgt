<?php

use App\Http\Controllers\ActionSuiviController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\SessionMobileController;
use App\Http\Controllers\MembresController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\CommentaireController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OAuthSgtController;
use App\Http\Controllers\OrdresIaWebController;
use App\Http\Controllers\PageRapportController;
use App\Http\Controllers\ProjetRapportController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\PreferencesPageController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RapportsAgentsController;
use App\Http\Controllers\SessionsAgentsController;
use App\Http\Controllers\TachesAgentsController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SousTacheController;
use App\Http\Controllers\TacheController;
use Illuminate\Support\Facades\Route;

// ── Auth ─────────────────────────────────────────────────────────────────────
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');
Route::post('/mobile/session', [SessionMobileController::class, 'store'])->middleware('throttle:emission-jeton');
Route::delete('/mobile/session', [SessionMobileController::class, 'destroy'])->middleware('auth:web');

Route::get('/.well-known/oauth-authorization-server', [OAuthSgtController::class, 'metadata']);
Route::get('/.well-known/oauth-protected-resource', [OAuthSgtController::class, 'resource']);

Route::prefix('oauth')->middleware('throttle:oauth-sgt')->group(function () {
    Route::post('/register', [OAuthSgtController::class, 'register']);
    Route::post('/token', [OAuthSgtController::class, 'token']);
    Route::post('/revoke', [OAuthSgtController::class, 'revoke']);
    Route::middleware(['auth', 'not-agent-account'])->group(function () {
        Route::get('/authorize', [OAuthSgtController::class, 'consentement'])->name('oauth.consentement');
        Route::post('/authorize', [OAuthSgtController::class, 'autoriser'])->name('oauth.autoriser');
    });
});

// ── App (auth requise — agents IA bloqués du web) ────────────────────────────
Route::middleware(['auth', 'not-agent-account'])->group(function () {

    Route::get('/', fn() => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    // ── Tâches ────────────────────────────────────────────────────────────────
    Route::get('/confirmer-mot-de-passe', [\App\Http\Controllers\Auth\ConfirmationMotDePasseController::class, 'show'])->name('password.confirm');
    Route::post('/confirmer-mot-de-passe', [\App\Http\Controllers\Auth\ConfirmationMotDePasseController::class, 'store'])
        ->middleware(['throttle:6,1,confirmation-mdp', 'throttle:20,60,confirmation-mdp-heure'])
        ->name('password.confirm.store');

    Route::get('/taches/archives', [TacheController::class, 'archives'])->name('taches.archives');
    Route::resource('taches', TacheController::class)->parameters(['taches' => 'tache'])
        ->middlewareFor(['store', 'update', 'destroy'], 'confirmation-provisoire');
    Route::patch('/taches/{tache}/restaurer', [TacheController::class, 'restaurer'])->name('taches.restaurer');
    Route::patch('/taches/{tache}/archiver', [TacheController::class, 'archiver'])->name('taches.archiver')->middleware('confirmation-provisoire');
    Route::patch('/taches/{tache}/statut', [TacheController::class, 'patchStatut'])->name('taches.statut')->middleware('confirmation-provisoire');
    Route::patch('/taches/{tache}/provisoire/lever', [TacheController::class, 'leverProvisoire'])->name('taches.provisoire.lever')->middleware('confirmation-provisoire'); // SEC-R10-001

    Route::middleware('role:manager')->group(function () {
        Route::get('/ordres-ia', [OrdresIaWebController::class, 'index'])->name('ordres-ia.index');
        Route::get('/ordres-ia/{ordre}', [OrdresIaWebController::class, 'show'])->name('ordres-ia.show');
        Route::post('/taches/{tache}/ordres-ia', [OrdresIaWebController::class, 'store'])->name('ordres-ia.store');
    });

    // ── Sous-tâches (AJAX) ────────────────────────────────────────────────────
    Route::post('/taches/{tache}/sous-taches', [SousTacheController::class, 'store'])->name('sous-taches.store');
    Route::patch('/sous-taches/{sousTache}/toggle', [SousTacheController::class, 'toggle'])->name('sous-taches.toggle');
    Route::delete('/sous-taches/{sousTache}', [SousTacheController::class, 'destroy'])->name('sous-taches.destroy');

    // ── Commentaires ──────────────────────────────────────────────────────────
    Route::post('/taches/{tache}/commentaires', [CommentaireController::class, 'store'])->name('commentaires.store');
    Route::delete('/commentaires/{commentaire}', [CommentaireController::class, 'destroy'])->name('commentaires.destroy');

    // ── Page Rapport général ──────────────────────────────────────────────────
    Route::get('/rapports', [PageRapportController::class, 'index'])->name('rapports.index');

    // ── Rapport par projet (RAPPORT-PROJETS-001) ──────────────────────────────
    // PROJETS-001 : le rapport par projet devient l'onglet « Vue d'ensemble » du menu Projets (301).
    Route::get('/rapports/projets', fn () => redirect()->route('projets.index', [], 301))->name('rapports.projets.index');
    Route::get('/rapports/projets/{code}', fn (string $code) => redirect()->route('projets.show', \App\Models\Projet::cle($code), 301))->name('rapports.projets.show');
    Route::post('/rapports/projets/{code}/notes', [ProjetRapportController::class, 'storeNote'])->name('rapports.notes.store');
    Route::delete('/rapports/notes/{note}', [ProjetRapportController::class, 'destroyNote'])->name('rapports.notes.destroy');
    Route::post('/rapports/projets/{code}/points', [ProjetRapportController::class, 'storePoint'])->name('rapports.points.store');
    Route::patch('/rapports/points/{point}/lever', [ProjetRapportController::class, 'leverPoint'])->name('rapports.points.lever');
    Route::patch('/rapports/revues/{revue}/decision', [ProjetRapportController::class, 'deciderRevue'])->name('rapports.revues.decider');

    // ── Projets (PROJETS-001, SGT #394) ──────────────────────────────────────
    Route::prefix('projets')->name('projets.')->controller(\App\Http\Controllers\ProjetController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/creer', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/reclasser', 'reclasser')->name('reclasser');
        Route::post('/reclasser', 'rattacher')->name('rattacher');
        Route::get('/{projet}', 'show')->name('show');
        Route::get('/{projet}/sprints', 'sprints')->name('sprints');
        Route::get('/{projet}/taches', 'taches')->name('taches');
        Route::get('/{projet}/reajustements', 'reajustements')->name('reajustements');
        Route::get('/{projet}/evaluations', 'evaluations')->name('evaluations');
        Route::get('/{projet}/modifier', 'edit')->name('edit');
        Route::put('/{projet}', 'update')->name('update');
        Route::post('/{projet}/fusionner', 'fusionner')->name('fusionner');
        Route::post('/{projet}/sprints', 'storeSprint')->name('sprints.store');
        Route::post('/{projet}/reajustements', 'storeReajustement')->name('reajustements.store');
        Route::scopeBindings()->group(function () {
            Route::put('/{projet}/sprints/{sprint}', 'updateSprint')->name('sprints.update');
            Route::post('/{projet}/sprints/{sprint}/statut', 'statutSprint')->name('sprints.statut');
            Route::post('/{projet}/sprints/{sprint}/accepter', 'accepterSprint')->name('sprints.accepter');
            Route::post('/{projet}/sprints/{sprint}/ecarter', 'ecarterSprint')->name('sprints.ecarter');
            Route::post('/{projet}/sprints/{sprint}/evaluer', 'evaluerSprint')->name('sprints.evaluer');
            Route::post('/{projet}/reajustements/{reajustement}/decider', 'deciderReajustement')->name('reajustements.decider');
            Route::post('/{projet}/reajustements/{reajustement}/integrer', 'integrerReajustement')->name('reajustements.integrer');
        });
    });

    // ── Rapports & Actions ────────────────────────────────────────────────────
    Route::post('/taches/{tache}/rapports', [RapportController::class, 'store'])->name('rapports.store');
    Route::delete('/rapports/{rapport}', [RapportController::class, 'destroy'])->name('rapports.destroy');
    Route::post('/taches/{tache}/actions', [ActionSuiviController::class, 'store'])->name('actions.store');
    Route::patch('/actions/{actionSuivi}/toggle', [ActionSuiviController::class, 'toggle'])->name('actions.toggle');
    Route::delete('/actions/{actionSuivi}', [ActionSuiviController::class, 'destroy'])->name('actions.destroy');

    // ── Notifications ─────────────────────────────────────────────────────────
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{id}/lue', [NotificationController::class, 'marquerLue'])->name('notifications.lue');
    Route::patch('/notifications/tout-lire', [NotificationController::class, 'toutLire'])->name('notifications.tout-lire');
    Route::get('/notifications/count', [NotificationController::class, 'count'])->name('notifications.count');

    // ── Préférences utilisateur ───────────────────────────────────────────────
    Route::post('/preferences/locale', [PreferenceController::class, 'setLocale'])->name('preferences.locale');
    Route::patch('/preferences/direction', [PreferenceController::class, 'setDirection'])->name('preferences.direction');

    // ── Profil utilisateur ────────────────────────────────────────────────────
    Route::delete('/profil/applications/{autorisation}', [OAuthSgtController::class, 'profil'])->name('profil.applications.revoquer');
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::patch('/profil/infos', [ProfilController::class, 'updateInfos'])->name('profil.updateInfos');
    Route::patch('/profil/password', [ProfilController::class, 'updatePassword'])->middleware('throttle:mot-de-passe-web')->name('profil.updatePassword');
    Route::patch('/profil/preferences', [ProfilController::class, 'updatePreferences'])->name('profil.updatePreferences');

    // ── Page Préférences (redirige vers profil) ───────────────────────────────
    Route::get('/preferences', [PreferencesPageController::class, 'index'])->name('preferences.index');

    // ── Agents IA — Rapports, Sessions & Tâches (Manager uniquement) ─────────
    Route::get('/agents/rapports', [RapportsAgentsController::class, 'index'])->name('agents.rapports')->middleware('role:manager');
    Route::get('/agents/sessions', [SessionsAgentsController::class, 'index'])->name('agents.sessions')->middleware('role:manager');
    Route::get('/agents/taches', [TachesAgentsController::class, 'index'])->name('agents.taches')->middleware('role:manager');

    // ── Membres (Manager uniquement) ──────────────────────────────────────────
    Route::resource('membres', MembresController::class)->middleware('role:manager')->parameters(['membres' => 'membre']);
    Route::post('/membres/agents', [MembresController::class, 'storeAgent'])->name('membres.storeAgent')->middleware('role:manager');

    // ── Sites (Manager uniquement) ────────────────────────────────────────────
    Route::resource('sites', SiteController::class)->middleware('role:manager');

});
