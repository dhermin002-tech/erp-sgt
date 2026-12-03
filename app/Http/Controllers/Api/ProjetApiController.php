<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Projet;
use App\Models\Reajustement;
use App\Models\Sprint;
use App\Services\GestionProjets;
use App\Services\RattachementTache;
use App\Services\SynchroMobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// PROJETS-001 (SGT #394) — lecture des projets, sprints et réajustements (mobile, MCP),
// proposition de réajustement, curseur de synchronisation mobile.
// Aucune décision par l'API en V1 (revue sécurité S2/E4) : les décisions se prennent sur le web.
class ProjetApiController extends Controller
{
    /** Projets où l'utilisateur peut créer une tâche (outil MCP lister_projets, formulaire mobile). */
    public function ouverts(Request $request): JsonResponse
    {
        return response()->json(['data' => app(RattachementTache::class)->projetsOuvertsPour($request->user())
            ->map(fn (Projet $p) => ['id' => $p->id, 'code' => $p->code, 'libelle' => $p->libelle, 'statut' => $p->statut])->values()]);
    }

    public function sprints(Request $request, string $code): JsonResponse
    {
        $projet = $this->projetVisible($request, $code);
        $manager = $request->user()->voitToutesLesTaches();
        $sprints = $projet->sprints()->withCount(['taches', 'taches as taches_terminees_count' => fn ($q) => $q->where('statut', 'termine')])
            ->with(['revues' => fn ($q) => $q->orderByDesc('revue_le')])->get();

        return response()->json(['data' => $sprints->map(fn (Sprint $s) => [
            // G2 C3 : l'évaluation (revue) n'est rendue qu'au manager.
            'id' => $s->id, 'numero' => $s->numero, 'reference' => $s->reference(), 'titre' => $s->titre, 'objectif' => $s->objectif,
            'origine' => $s->origine, 'statut' => $s->statut, 'statut_libelle' => $s->libelleStatut(),
            'date_debut_prevue' => $s->date_debut_prevue?->format('Y-m-d'), 'date_fin_prevue' => $s->date_fin_prevue?->format('Y-m-d'),
            'date_debut_reelle' => $s->date_debut_reelle?->format('Y-m-d'), 'date_fin_reelle' => $s->date_fin_reelle?->format('Y-m-d'),
            'nb_taches' => $s->taches_count, 'nb_terminees' => $s->taches_terminees_count,
            'evaluation' => $manager && ($r = $s->revues->first()) ? ['score' => $r->score, 'verdict' => $r->verdict, 'verdict_libelle' => $r->libelleVerdict()] : null,
            'validation_forcee' => $s->validation_forcee,
        ])]);
    }

    public function reajustements(Request $request, string $code): JsonResponse
    {
        $projet = $this->projetVisible($request, $code);
        $manager = $request->user()->isManager();

        return response()->json(['data' => $projet->reajustements()->with(['proposePar:id,prenom,nom', 'decidePar:id,prenom,nom', 'sprint:id,numero'])->get()
            ->map(fn (Reajustement $r) => [
                'id' => $r->id, 'reference' => $r->reference, 'type' => $r->type, 'type_libelle' => $r->libelleType(),
                'titre' => $r->titre, 'motif' => $r->motif, 'perimetre' => $r->perimetre,
                'statut' => $r->statut, 'statut_libelle' => $r->libelleStatut(),
                'impact_delai_jours' => $r->impact_delai_jours,
                'impact_budget_fcfa' => $manager ? $r->impact_budget_fcfa : null, // E2 : budget au manager seul
                'sprint' => $r->sprint ? 'S' . $r->sprint->numero : null,
                'propose_par' => $r->proposePar?->nom_complet, 'propose_le' => $r->created_at?->toIso8601String(),
                'decide_par' => $r->decidePar?->nom_complet, 'decide_le' => $r->decide_le?->toIso8601String(),
                'motif_decision' => $manager ? $r->motif_decision : null,
            ])]);
    }

    /** Proposition : membre du projet, manager ou compte agent (mcp:write). La décision reste au manager, sur le web. */
    public function proposerReajustement(Request $request, string $code): JsonResponse
    {
        $projet = $this->projetVisible($request, $code, pourAgent: true);
        $data = $request->validate([
            'type'               => ['required', Rule::in(array_keys(config('projets.types_reajustement')))],
            'titre'              => 'required|string|min:3|max:255',
            'motif'              => 'required|string|min:3|max:5000',
            'perimetre'          => 'nullable|string|max:5000',
            'impact_delai_jours' => 'nullable|integer|between:-365,365',
            'impact_budget_fcfa' => 'nullable|integer|between:-1000000000000,1000000000000',
            'sprint_id'          => ['nullable', 'integer', Rule::exists('sprints', 'id')->where('projet_id', $projet->id)->whereNull('deleted_at')],
        ]);
        abort_if($projet->statut === 'clos', 422, 'Ce projet est clos : il n’accepte plus de réajustement.');
        if (! $request->user()->isManager()) {
            unset($data['impact_budget_fcfa']); // E2 : le budget est l'affaire du manager
        }
        $raj = app(GestionProjets::class)->proposerReajustement($projet, $data, $request->user());

        return response()->json(['message' => "Réajustement {$raj->reference} proposé. Le manager en est informé.",
            'data' => ['id' => $raj->id, 'reference' => $raj->reference, 'statut' => $raj->statut]], 201);
    }

    /**
     * AUD-005 : le project-agent dépose le plan de conception (sprints « proposés »).
     * Réservé au manager et aux comptes agents ; l'acceptation se fait sur le web.
     */
    public function proposerPlan(Request $request, string $code): JsonResponse
    {
        abort_unless($request->user()->isManager() || $request->user()->isAgentIa(), 403, 'Réservé au manager et aux comptes agents.');
        $projet = $this->projetVisible($request, $code, pourAgent: true);
        $data = $request->validate([
            'sprints'                     => 'required|array|min:1|max:20',
            'sprints.*.titre'             => 'required|string|min:2|max:160',
            'sprints.*.objectif'          => 'nullable|string|max:5000',
            'sprints.*.date_debut_prevue' => 'nullable|date',
            'sprints.*.date_fin_prevue'   => 'nullable|date',
        ]);
        foreach ($data['sprints'] as $i => $s) {
            if (! empty($s['date_debut_prevue']) && ! empty($s['date_fin_prevue']) && $s['date_fin_prevue'] < $s['date_debut_prevue']) {
                throw \Illuminate\Validation\ValidationException::withMessages(["sprints.$i.date_fin_prevue" => 'La fin prévue doit suivre le début prévu.']);
            }
        }
        $sprints = app(GestionProjets::class)->proposerPlan($projet, $data['sprints'], $request->user());

        return response()->json([
            'message' => count($sprints) . ' sprint(s) proposé(s) : le manager les accepte ou les écarte sur le web.',
            'data' => array_map(fn (Sprint $s) => ['id' => $s->id, 'reference' => $s->reference(), 'titre' => $s->titre, 'statut' => $s->statut], $sprints),
        ], 201);
    }

    /** Curseur opaque (E5) : le mobile recharge ses écrans quand il change. */
    public function curseur(Request $request): JsonResponse
    {
        return response()->json(['curseur' => app(SynchroMobile::class)->curseur($request->user())])
            ->header('Cache-Control', 'private, no-store');
    }

    private function projetVisible(Request $request, string $code, bool $pourAgent = false): Projet
    {
        $user = $request->user();
        $projet = Projet::reels()->where('code', Projet::cle($code))->first();
        $visible = $projet && ($user->isManager() || ($pourAgent && $user->isAgentIa())
            || Projet::reels()->visiblesPar($user)->whereKey($projet->id)->exists());
        abort_unless($visible, 404, 'Projet inconnu ou non visible.');

        return $projet;
    }
}
