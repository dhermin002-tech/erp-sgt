<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Models\Reajustement;
use App\Models\RevueDoyen;
use App\Models\Sprint;
use App\Models\Tache;
use App\Models\User;
use App\Services\GestionProjets;
use App\Services\RapportProjetService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

// PROJETS-001 (SGT #394) — menu Projets : liste, fiche à 5 onglets (Vue d'ensemble, Sprints,
// Tâches, Réajustements, Évaluations), reclassement et fusion. Décisions = manager, session web (E1).
class ProjetController extends Controller
{
    public function __construct(private RapportProjetService $rapport, private GestionProjets $gestion) {}

    // ── Liste ───────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $user = $request->user();
        $filtre = in_array($request->query('filtre'), ['actifs', 'livres', 'clos', 'tous'], true) ? $request->query('filtre') : 'actifs';
        $recherche = trim((string) $request->query('q'));

        $parCode = $this->rapport->portefeuille($user)->keyBy('code');
        $projets = Projet::reels()->visiblesPar($user)
            ->with(['chefProjet:id,prenom,nom', 'sprints' => fn ($q) => $q->whereIn('statut', ['en_cours', 'en_revue', 'bloque'])])
            ->withCount(['reajustements as raj_a_decider' => fn ($q) => $q->where('statut', 'propose'), 'sprints'])
            ->get();

        $cartes = $projets->map(function (Projet $p) use ($parCode) {
            $ligne = $parCode->get($p->code);
            $stats = $ligne['stats'] ?? ['avancement' => 0, 'nb_taches' => 0, 'nb_terminees' => 0, 'nb_en_retard' => 0, 'nb_figees' => 0];
            $enRetardCible = $p->date_cible && $p->date_cible->isPast() && ! in_array($p->statut, ['livre', 'clos'], true);
            $sante = (($ligne['nb_p0'] ?? 0) || $stats['nb_en_retard'] || $enRetardCible) ? 'ko'
                : ((($ligne['points_ouverts'] ?? 0) || $stats['nb_figees'] || $p->raj_a_decider) ? 'attention' : 'ok');

            return ['projet' => $p, 'stats' => $stats, 'sante' => $sante, 'nb_p0' => $ligne['nb_p0'] ?? 0,
                'points_ouverts' => $ligne['points_ouverts'] ?? 0, 'derniere_revue' => $ligne['derniere_revue'] ?? null,
                'sprint_courant' => $p->sprints->sortBy('numero')->first()];
        });

        $comptes = [
            'actifs' => $cartes->filter(fn ($c) => in_array($c['projet']->statut, ['cadrage', 'en_cours', 'suspendu'], true))->count(),
            'livres' => $cartes->where('projet.statut', 'livre')->count(),
            'clos'   => $cartes->where('projet.statut', 'clos')->count(),
            'tous'   => $cartes->count(),
        ];
        $cartes = $cartes->filter(fn ($c) => match ($filtre) {
            'actifs' => in_array($c['projet']->statut, ['cadrage', 'en_cours', 'suspendu'], true),
            'livres' => $c['projet']->statut === 'livre',
            'clos'   => $c['projet']->statut === 'clos',
            default  => true,
        })->filter(fn ($c) => $recherche === '' || str_contains(mb_strtolower($c['projet']->libelle . ' ' . $c['projet']->client), mb_strtolower($recherche)));

        // Tri serveur (revue design §2.3) : santé, réajustements à décider, date cible, libellé ; clos et livrés après.
        $rangSante = ['ko' => 0, 'attention' => 1, 'ok' => 2];
        $cartes = $cartes->sortBy([
            fn ($a, $b) => (int) in_array($a['projet']->statut, ['livre', 'clos'], true) <=> (int) in_array($b['projet']->statut, ['livre', 'clos'], true),
            fn ($a, $b) => $rangSante[$a['sante']] <=> $rangSante[$b['sante']],
            fn ($a, $b) => $b['projet']->raj_a_decider <=> $a['projet']->raj_a_decider,
            fn ($a, $b) => ($a['projet']->date_cible?->timestamp ?? PHP_INT_MAX) <=> ($b['projet']->date_cible?->timestamp ?? PHP_INT_MAX),
            fn ($a, $b) => strcasecmp($a['projet']->libelle, $b['projet']->libelle),
        ])->values();

        $aReclasser = $user->isManager() ? Tache::whereHas('projetRattache', fn ($q) => $q->where('technique', true))->count() : 0;

        return view('projets.index', compact('cartes', 'filtre', 'recherche', 'comptes', 'aReclasser'));
    }

    // ── Création / modification (manager) ───────────────────────────────────

    public function create(Request $request)
    {
        $this->exigerManager($request);

        return view('projets.form', ['projet' => new Projet(['statut' => 'cadrage']), 'chefs' => $this->chefsPossibles()]);
    }

    public function store(Request $request)
    {
        $this->exigerManager($request);
        $data = $this->validerProjet($request);
        $projet = $this->gestion->creerProjet($data, $request->user());

        return redirect()->route('projets.show', $projet)->with('success', "Projet {$projet->libelle} créé.");
    }

    public function edit(Request $request, Projet $projet)
    {
        $this->exigerManager($request);
        abort_if($projet->technique, 404);

        return view('projets.form', ['projet' => $projet, 'chefs' => $this->chefsPossibles()]);
    }

    public function update(Request $request, Projet $projet)
    {
        $this->exigerManager($request);
        abort_if($projet->technique, 404);
        $data = $this->validerProjet($request, $projet);
        $request->validate(['motif_statut' => 'nullable|string|max:1000']);
        $statut = $data['statut'];
        unset($data['statut']);
        $this->gestion->modifierProjet($projet, $data, $request->user());
        if ($statut !== $projet->statut) {
            $this->gestion->changerStatutProjet($projet, $statut, $request->user(), $request->input('motif_statut'));
        }

        return redirect()->route('projets.show', $projet)->with('success', 'Projet mis à jour.');
    }

    public function fusionner(Request $request, Projet $projet)
    {
        $this->exigerManager($request);
        $data = $request->validate([
            'cible_id' => ['required', 'integer', Rule::exists('projets', 'id')->whereNull('deleted_at')->where('technique', false)],
            'motif'    => 'required|string|min:3|max:1000',
        ]);
        $cible = Projet::findOrFail($data['cible_id']);
        $this->gestion->fusionner($projet, $cible, $request->user(), $data['motif']);

        return redirect()->route('projets.show', $cible)->with('success', "Projet {$projet->libelle} fusionné dans {$cible->libelle}.");
    }

    // ── Fiche : 5 onglets = 5 adresses ──────────────────────────────────────

    public function show(Request $request, Projet $projet)
    {
        $fiche = $this->rapport->fiche($request->user(), $projet->code);
        abort_if($fiche === null || ($projet->technique && ! $request->user()->isManager()), 404);
        $entete = $this->entete($request, $projet, 'vue');

        return view('rapports.projets.show', compact('fiche') + $entete + [
            'impactBudget' => (int) $projet->reajustements()->whereIn('statut', ['accepte', 'integre'])->sum('impact_budget_fcfa'),
            'impactDelai'  => (int) $projet->reajustements()->whereIn('statut', ['accepte', 'integre'])->sum('impact_delai_jours'),
        ]);
    }

    public function sprints(Request $request, Projet $projet)
    {
        $entete = $this->entete($request, $projet, 'sprints');
        $sprints = $projet->sprints()->with(['revues' => fn ($q) => $q->orderByDesc('revue_le'), 'reajustement:id,reference', 'validePar:id,prenom,nom'])
            ->withCount(['taches', 'taches as taches_terminees_count' => fn ($q) => $q->where('statut', 'termine')])->get();
        $bloquants = $sprints->mapWithKeys(fn (Sprint $s) => [$s->id => $this->gestion->bloquantsValidation($s)]);

        return view('projets.sprints', compact('sprints', 'bloquants') + $entete);
    }

    public function taches(Request $request, Projet $projet)
    {
        $entete = $this->entete($request, $projet, 'taches');
        $taches = Tache::where('projet_id', $projet->id)->visiblePar($request->user())
            ->with(['responsables:id,prenom,nom', 'reajustement:id,reference'])->orderByRaw("CASE WHEN statut = 'termine' THEN 1 ELSE 0 END")
            ->orderBy('date_echeance')->get();
        $groupes = $taches->groupBy(fn ($t) => $t->sprint_id ?? 0);
        $sprints = $projet->sprints()->get()->keyBy('id');

        return view('projets.taches', compact('groupes', 'sprints') + $entete);
    }

    public function reajustements(Request $request, Projet $projet)
    {
        $entete = $this->entete($request, $projet, 'reajustements');
        $statut = in_array($request->query('statut'), array_keys(config('projets.statuts_reajustement')), true) ? $request->query('statut') : null;
        $tous = $projet->reajustements()->with(['proposePar:id,prenom,nom', 'decidePar:id,prenom,nom', 'sprint:id,numero,titre'])
            ->withCount('taches')->get();
        $ordre = ['propose' => 0, 'accepte' => 1, 'integre' => 2, 'refuse' => 3];
        $liste = $tous->when($statut, fn ($c) => $c->where('statut', $statut))
            ->sortBy([fn ($a, $b) => $ordre[$a->statut] <=> $ordre[$b->statut], fn ($a, $b) => $a->statut === 'propose' ? $a->id <=> $b->id : $b->id <=> $a->id])->values();
        $acceptes = $tous->whereIn('statut', ['accepte', 'integre']);
        $synthese = [
            'compte' => $tous->countBy('statut'),
            'delai'  => (int) $acceptes->sum('impact_delai_jours'),
            'budget' => (int) $acceptes->sum('impact_budget_fcfa'),
        ];
        $sprintsOuverts = $projet->sprints()->whereNotIn('statut', ['valide', 'propose'])->get();
        $peutProposer = $this->peutProposer($request->user(), $projet);

        return view('projets.reajustements', compact('liste', 'synthese', 'statut', 'sprintsOuverts', 'peutProposer') + $entete);
    }

    public function evaluations(Request $request, Projet $projet)
    {
        $entete = $this->entete($request, $projet, 'evaluations');
        abort_unless($request->user()->isManager(), 404); // revues des doyens : manager seul (E2)
        $revues = $projet->revues()->with(['sprint:id,numero,titre', 'tache:id,titre', 'auteur:id,prenom,nom'])->orderByDesc('revue_le')->get();
        $groupes = $revues->groupBy(fn ($r) => $r->sprint_id ?? 0);
        $sprints = $projet->sprints()->get()->keyBy('id');

        return view('projets.evaluations', compact('groupes', 'sprints') + $entete);
    }

    // ── Sprints (manager) ───────────────────────────────────────────────────

    public function storeSprint(Request $request, Projet $projet)
    {
        $this->exigerManager($request);
        $sprint = $this->gestion->creerSprint($projet, $this->validerSprint($request), $request->user());
        // Un sprint créé par le manager est directement planifié.

        return redirect()->route('projets.sprints', $projet)->with('success', "Sprint S{$sprint->numero} planifié.");
    }

    public function updateSprint(Request $request, Projet $projet, Sprint $sprint)
    {
        $this->exigerManager($request);
        $this->gestion->modifierSprint($sprint, $this->validerSprint($request), $request->user());

        return redirect()->route('projets.sprints', $projet)->with('success', "Sprint S{$sprint->numero} mis à jour.");
    }

    public function accepterSprint(Request $request, Projet $projet, Sprint $sprint)
    {
        $this->exigerManager($request);
        $this->gestion->accepterSprintPropose($sprint, $request->user());

        return redirect()->route('projets.sprints', $projet)->with('success', "Sprint S{$sprint->numero} accepté dans le plan.");
    }

    public function ecarterSprint(Request $request, Projet $projet, Sprint $sprint)
    {
        $this->exigerManager($request);
        $motif = $request->validate(['motif' => 'nullable|string|max:1000'])['motif'] ?? null;
        $this->gestion->ecarterSprintPropose($sprint, $request->user(), $motif);

        return redirect()->route('projets.sprints', $projet)->with('success', "Sprint S{$sprint->numero} écarté du plan.");
    }

    public function statutSprint(Request $request, Projet $projet, Sprint $sprint)
    {
        $this->exigerManager($request);
        $data = $request->validate([
            'statut' => ['required', Rule::in(['planifie', 'en_cours', 'en_revue', 'bloque'])],
            'motif'  => 'nullable|string|max:1000',
        ]);
        $this->gestion->changerStatutSprint($sprint, $data['statut'], $request->user(), $data['motif'] ?? null);

        return redirect()->route('projets.sprints', $projet)->with('success', "Sprint S{$sprint->numero} : {$sprint->libelleStatut()}.");
    }

    public function evaluerSprint(Request $request, Projet $projet, Sprint $sprint)
    {
        $this->exigerManager($request);
        $data = $request->validate([
            'score'       => 'required|integer|min:0|max:100',
            'verdict'     => ['required', Rule::in(config('projets.verdicts'))],
            'evaluateur'  => 'nullable|string|max:60',
            'commentaire' => 'nullable|string|max:20000',
            'valider'     => 'nullable|boolean',
            'forcer'      => 'nullable|boolean',
            'motif'       => 'nullable|string|max:1000',
        ]);
        $valider = (bool) ($data['valider'] ?? false);
        $this->gestion->evaluerEtValider($sprint, $data, $request->user(), $valider, (bool) ($data['forcer'] ?? false), $data['motif'] ?? null);

        return redirect()->route('projets.sprints', $projet)
            ->with('success', $valider ? "Sprint S{$sprint->numero} validé." : "Évaluation du sprint S{$sprint->numero} enregistrée.");
    }

    // ── Réajustements ───────────────────────────────────────────────────────

    public function storeReajustement(Request $request, Projet $projet)
    {
        abort_unless($this->peutProposer($request->user(), $projet), 403);
        $data = $request->validate([
            'type'               => ['required', Rule::in(array_keys(config('projets.types_reajustement')))],
            'titre'              => 'required|string|min:3|max:255',
            'motif'              => 'required|string|min:3|max:5000',
            'perimetre'          => 'nullable|string|max:5000',
            'impact_delai_jours' => 'nullable|integer|between:-365,365',
            'impact_budget_fcfa' => 'nullable|integer|between:-1000000000000,1000000000000',
            'sprint_id'          => ['nullable', 'integer', Rule::exists('sprints', 'id')->where('projet_id', $projet->id)->whereNull('deleted_at')],
        ]);
        if (! $request->user()->isManager()) {
            unset($data['impact_budget_fcfa']); // le budget n'est pas visible du membre (E2)
        }
        $raj = $this->gestion->proposerReajustement($projet, $data, $request->user());

        return redirect()->route('projets.reajustements', $projet)->with('success', "Réajustement {$raj->reference} proposé. Le manager en est informé.");
    }

    public function deciderReajustement(Request $request, Projet $projet, Reajustement $reajustement)
    {
        $this->exigerManager($request);
        $data = $request->validate([
            'decision'         => ['required', Rule::in(['accepte', 'refuse'])],
            'motif_decision'   => 'nullable|string|max:2000',
            'creer_sprint'     => 'nullable|boolean',
            'sprint_titre'     => 'nullable|required_if:creer_sprint,1|string|max:160',
        ]);
        $nouveauSprint = ($data['creer_sprint'] ?? false) && $data['decision'] === 'accepte'
            ? ['titre' => $data['sprint_titre'], 'objectif' => $reajustement->titre] : null;
        $this->gestion->deciderReajustement($reajustement, $data['decision'], $request->user(), $data['motif_decision'] ?? null, $nouveauSprint);
        $verbe = $data['decision'] === 'accepte' ? 'accepté' : 'refusé';

        return redirect()->route('projets.reajustements', $projet)->with('success', "Réajustement {$reajustement->reference} {$verbe}.");
    }

    public function integrerReajustement(Request $request, Projet $projet, Reajustement $reajustement)
    {
        $this->exigerManager($request);
        $this->gestion->marquerIntegre($reajustement, $request->user());

        return redirect()->route('projets.reajustements', $projet)->with('success', "Réajustement {$reajustement->reference} intégré.");
    }

    // ── Reclassement (manager) ──────────────────────────────────────────────

    public function reclasser(Request $request)
    {
        $this->exigerManager($request);
        $recherche = trim((string) $request->query('q'));
        $taches = Tache::whereHas('projetRattache', fn ($q) => $q->where('technique', true))
            ->when($recherche !== '', fn ($q) => $q->where('titre', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $recherche) . '%'))
            ->orderByDesc('created_at')->paginate(50)->withQueryString();
        // Suggestion = l'ancienne déduction depuis le titre, si elle désigne un projet existant.
        $suggestions = $taches->getCollection()->mapWithKeys(fn (Tache $t) => [$t->id => Projet::trouver(Projet::libelleDe(null, $t->titre))]);
        $projets = Projet::reels()->where('statut', '!=', 'clos')->orderBy('libelle')->get(['id', 'code', 'libelle']);
        $sprints = Sprint::whereIn('projet_id', $projets->pluck('id'))->whereNotIn('statut', ['valide', 'propose'])->orderBy('numero')->get(['id', 'projet_id', 'numero', 'titre']);
        $total = $taches->total();

        return view('projets.reclasser', compact('taches', 'suggestions', 'projets', 'sprints', 'recherche', 'total'));
    }

    public function rattacher(Request $request)
    {
        $this->exigerManager($request);
        $data = $request->validate([
            'taches'    => 'required|array|min:1|max:200',
            'taches.*'  => 'integer|distinct',
            'projet_id' => ['required', 'integer', Rule::exists('projets', 'id')->whereNull('deleted_at')->where('technique', false)],
            'sprint_id' => 'nullable|integer',
        ], ['taches.required' => 'Choisissez au moins une tâche.']);
        $projet = Projet::findOrFail($data['projet_id']);
        $sprint = ! empty($data['sprint_id']) ? Sprint::where('projet_id', $projet->id)->findOrFail($data['sprint_id']) : null;
        $n = $this->gestion->rattacher($data['taches'], $projet, $sprint, $request->user(), 'Reclassement');

        return back()->with('success', "{$n} tâche" . ($n > 1 ? 's' : '') . " rattachée" . ($n > 1 ? 's' : '') . " au projet {$projet->libelle}.");
    }

    // ── Outils ──────────────────────────────────────────────────────────────

    /** En-tête commun : contrôle de visibilité (même 404 qu'un projet inconnu, E2) et compteurs d'onglets. */
    private function entete(Request $request, Projet $projet, string $onglet): array
    {
        $user = $request->user();
        abort_unless($user->isManager() || ($projet->technique === false
            && Projet::reels()->visiblesPar($user)->whereKey($projet->id)->exists()), 404);
        $projet->loadMissing('chefProjet:id,prenom,nom');
        $sprintCourant = $projet->sprints()->whereIn('statut', ['en_cours', 'en_revue', 'bloque'])
            ->withCount(['taches', 'taches as taches_terminees_count' => fn ($q) => $q->where('statut', 'termine')])->first();

        return [
            'projetModele'  => $projet,
            'onglet'        => $onglet,
            'sprintCourant' => $sprintCourant,
            'compteurs'     => [
                'sprints'        => $projet->sprints()->count(),
                'taches'         => Tache::where('projet_id', $projet->id)->visiblePar($user)->count(),
                'reajustements'  => $projet->reajustements()->count(),
                'raj_a_decider'  => $projet->reajustements()->where('statut', 'propose')->count(),
                'evaluations'    => $user->isManager() ? $projet->revues()->count() : null,
            ],
        ];
    }

    private function peutProposer(User $user, Projet $projet): bool
    {
        return ! $projet->technique && ! in_array($projet->statut, ['clos'], true)
            && ($user->isManager() || $user->isAgentIa() || $projet->estMembre($user));
    }

    private function exigerManager(Request $request): void
    {
        abort_unless($request->user()->isManager(), 403, 'Réservé au manager.');
    }

    private function chefsPossibles(): Collection
    {
        return User::where('type_compte', 'humain')->orderBy('nom')->get(['id', 'prenom', 'nom']);
    }

    private function validerProjet(Request $request, ?Projet $projet = null): array
    {
        $data = $request->validate([
            'libelle'          => 'required|string|max:120',
            'code'             => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9 ._\'-]+$/'],
            'client'           => 'nullable|string|max:120',
            'objectif'         => 'nullable|string|max:5000',
            'description'      => 'nullable|string|max:10000',
            'statut'           => ['required', Rule::in(array_keys(config('projets.statuts')))],
            'mode_gouvernance' => ['nullable', Rule::in(['A', 'B'])],
            'chef_projet_id'   => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'date_debut'       => 'nullable|date',
            'date_cible'       => 'nullable|date|after_or_equal:date_debut',
            'budget_fcfa'      => 'nullable|integer|min:0|max:1000000000000',
            'depot_git'        => 'nullable|url:https|max:255',
            'url_production'   => 'nullable|url:https|max:255',
        ], [
            'code.regex' => 'Le code ne contient que des lettres, chiffres, espaces et tirets.',
            'date_cible.after_or_equal' => 'La date cible doit suivre la date de début.',
        ]);
        $code = Projet::cle($data['code']);
        $existe = Projet::withTrashed()->where('code', $code)->when($projet, fn ($q) => $q->whereKeyNot($projet->id))->exists();
        if ($existe || $code === config('projets.sans_projet')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code' => "Le code {$code} est déjà utilisé."]);
        }
        $data['code'] = $code;

        return $data;
    }

    private function validerSprint(Request $request): array
    {
        return $request->validate([
            'titre'             => 'required|string|min:2|max:160',
            'objectif'          => 'nullable|string|max:5000',
            'date_debut_prevue' => 'nullable|date',
            'date_fin_prevue'   => 'nullable|date|after_or_equal:date_debut_prevue',
        ], ['date_fin_prevue.after_or_equal' => 'La fin prévue doit suivre le début prévu.']);
    }
}
