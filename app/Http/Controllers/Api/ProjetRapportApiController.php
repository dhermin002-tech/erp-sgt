<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NoteProjet;
use App\Models\PointAttention;
use App\Models\Projet;
use App\Models\RevueDoyen;
use App\Models\Tache;
use App\Services\RapportProjetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// RAPPORT-PROJETS-001 — API utilisée par les outils MCP des doyens et agents.
// Revues et points : écriture réservée au manager et aux comptes agent_ia ; auteur forcé côté serveur.
class ProjetRapportApiController extends Controller
{
    public function __construct(private RapportProjetService $service) {}

    public function index(Request $request): JsonResponse
    {
        $avecRevues = $request->user()->voitToutesLesTaches();

        return response()->json(['data' => $this->service->portefeuille($request->user())->map(fn ($p) => [
            'code' => $p['code'], 'libelle' => $p['libelle'],
            'avancement' => $p['stats']['avancement'], 'nb_taches' => $p['stats']['nb_taches'],
            'nb_terminees' => $p['stats']['nb_terminees'], 'nb_en_retard' => $p['stats']['nb_en_retard'],
            'nb_figees' => $p['stats']['nb_figees'], 'points_ouverts' => $p['points_ouverts'], 'nb_p0' => $p['nb_p0'],
            'derniere_revue' => $avecRevues && $p['derniere_revue'] ? $this->revue($p['derniere_revue']) : null,
        ])]);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $f = $this->service->fiche($request->user(), $code);
        abort_if($f === null, 404, 'Projet inconnu ou non visible.');
        $manager = $request->user()->voitToutesLesTaches();

        return response()->json(['data' => [
            'code' => $f['code'], 'libelle' => $f['libelle'], 'stats' => collect($f['stats'])->except('derniere_activite'),
            'grands_titres' => $f['grands_titres']->map(fn ($g) => [
                'id' => $g['tache']->id, 'titre' => $g['tache']->titre, 'statut' => $g['tache']->statut,
                'priorite' => $g['tache']->priorite, 'progression' => $g['progression'],
                'en_retard' => $g['en_retard'], 'figee' => $g['figee'],
                'etapes' => $g['tache']->sous_taches_terminees_count . '/' . $g['tache']->sous_taches_count,
            ]),
            'revues' => $f['revues']->map(fn ($r) => $this->revue($r)),
            'points_attention' => $f['points']->map(fn ($p) => [
                'id' => $p->id, 'gravite' => $p->gravite, 'libelle' => $p->libelle, 'statut' => $p->statut,
                'tache_id' => $p->tache_id, 'origine' => $p->origine, 'cree_le' => $p->created_at?->toIso8601String(),
                'detail' => ($manager || ! $p->revue_id) ? $p->detail : null, 'revue_id' => $manager ? $p->revue_id : null,
            ]),
            'notes' => $f['notes']->map(fn ($n) => ['id' => $n->id, 'contenu' => $n->contenu, 'epinglee' => $n->epinglee, 'cree_le' => $n->created_at?->toIso8601String()]),
            'dernier_rapport_evolution' => $f['syntheses']->first()?->only(['titre', 'contenu', 'created_at']),
        ]]);
    }

    public function storeRevue(Request $request, string $code): JsonResponse
    {
        $this->exigerRedacteur($request);
        $projet = $this->projet($request, $code);
        $data = $request->validate([
            'doyen_code'     => 'required|string|max:60',
            'domaine'        => 'required|string|max:40',
            'verdict'        => ['required', Rule::in(config('projets.verdicts'))],
            'score'          => 'nullable|integer|min:0|max:100',
            'tache_id'       => 'nullable|integer|exists:taches,id',
            'points_valides' => 'nullable|string|max:20000',
            'risques'        => 'nullable|string|max:20000',
            'corrections'    => 'nullable|string|max:20000',
            'contenu'        => 'nullable|string|max:200000',
            'source'         => 'nullable|string|max:255',
            'revue_le'       => 'nullable|date',
            'empreinte'      => 'nullable|string|size:64',
        ]);

        $this->exigerTacheDuProjet($data['tache_id'] ?? null, $projet);

        if (! empty($data['empreinte']) && ($existante = RevueDoyen::where('empreinte', $data['empreinte'])->first())) {
            return response()->json(['message' => 'Revue déjà enregistrée.', 'data' => $this->revue($existante)], 200);
        }

        $revue = RevueDoyen::create([
            ...$data,
            'projet_id' => $projet->id,
            'auteur_id' => $request->user()->id,
            'revue_le'  => $data['revue_le'] ?? now(),
        ]);

        return response()->json(['message' => 'Revue enregistrée.', 'data' => $this->revue($revue)], 201);
    }

    public function storePoint(Request $request, string $code): JsonResponse
    {
        $this->exigerRedacteur($request);
        $projet = $this->projet($request, $code);
        $data = $request->validate([
            'gravite'  => ['required', Rule::in(config('projets.gravites'))],
            'libelle'  => 'required|string|max:255',
            'detail'   => 'nullable|string|max:5000',
            'tache_id' => 'nullable|integer|exists:taches,id',
            'revue_id' => ['nullable', 'integer', Rule::exists('revues_doyens', 'id')->where('projet_id', $projet->id)],
            'origine'  => ['nullable', Rule::in(config('projets.origines'))],
        ]);

        $this->exigerTacheDuProjet($data['tache_id'] ?? null, $projet);

        $point = PointAttention::create([
            ...$data,
            'projet_id'   => $projet->id,
            'origine'     => $data['origine'] ?? ($request->user()->isAgentIa() ? 'agent' : 'manager'),
            'signale_par' => $request->user()->id,
            'statut'      => 'ouvert',
        ]);

        return response()->json(['message' => "Point d'attention signalé.", 'data' => ['id' => $point->id, 'gravite' => $point->gravite, 'libelle' => $point->libelle]], 201);
    }

    public function leverPoint(Request $request, PointAttention $point): JsonResponse
    {
        $this->exigerRedacteur($request);
        $data = $request->validate(['motif_levee' => 'nullable|string|max:2000']);
        abort_if($point->statut !== 'ouvert', 422, 'Point déjà levé.');
        $point->lever($request->user(), $data['motif_levee'] ?? null);

        return response()->json(['message' => "Point d'attention levé.", 'data' => ['id' => $point->id, 'statut' => $point->statut]]);
    }

    public function storeNote(Request $request, string $code): JsonResponse
    {
        $projet = $this->projet($request, $code);
        $visibles = $this->service->taches($request->user())->filter(fn ($t) => Projet::cleTache($t) === $projet->code)->pluck('id')->all();
        // G2 C4 : appartenance au projet, pas simple création d'une tâche.
        abort_if(! $this->estRedacteur($request)
            && ! Projet::reels()->visiblesPar($request->user())->whereKey($projet->id)->exists(), 404, 'Projet inconnu ou non visible.');
        $data = $request->validate([
            'contenu'  => 'required|string|max:5000',
            'tache_id' => ['nullable', 'integer', Rule::exists('taches', 'id')],
            'epinglee' => 'nullable|boolean',
        ]);
        $this->exigerTacheDuProjet($data['tache_id'] ?? null, $projet);
        abort_if(! $this->estRedacteur($request) && isset($data['tache_id']) && ! in_array($data['tache_id'], $visibles, true), 422, 'Tâche hors de ce projet.');

        $note = NoteProjet::create([
            'projet_id' => $projet->id,
            'tache_id'  => $data['tache_id'] ?? null,
            'auteur_id' => $request->user()->id,
            'contenu'   => $data['contenu'],
            'epinglee'  => $request->user()->isManager() && ($data['epinglee'] ?? false),
        ]);

        return response()->json(['message' => 'Note ajoutée.', 'data' => ['id' => $note->id]], 201);
    }

    private function exigerRedacteur(Request $request): void
    {
        abort_unless($this->estRedacteur($request), 403, 'Réservé au manager et aux comptes agents.');
    }

    /** Code inconnu = 422 avec la liste des codes valides (jamais de création implicite). */
    private function projet(Request $request, string $code): Projet
    {
        $projet = Projet::trouver($code);
        if (! $projet) {
            abort_unless($this->estRedacteur($request), 404, 'Projet inconnu ou non visible.');
            abort(response()->json([
                'message' => "Projet « $code » inconnu.",
                'codes_valides' => Projet::where('actif', true)->orderBy('code')->pluck('code'),
            ], 422));
        }

        return $projet;
    }

    private function estRedacteur(Request $request): bool
    {
        return $request->user()->isManager() || $request->user()->isAgentIa();
    }

    /** Une tâche rattachée doit appartenir au projet. */
    private function exigerTacheDuProjet(?int $tacheId, Projet $projet): void
    {
        if ($tacheId === null) {
            return;
        }
        $tache = Tache::find($tacheId);
        abort_if(! $tache || Projet::cleTache($tache) !== $projet->code, 422, 'Tâche hors de ce projet.');
    }

    private function revue(RevueDoyen $r): array
    {
        return [
            'id' => $r->id, 'doyen_code' => $r->doyen_code, 'domaine' => $r->domaine,
            'verdict' => $r->verdict, 'verdict_libelle' => $r->libelleVerdict(), 'score' => $r->score,
            'tache_id' => $r->tache_id, 'decision_manager' => $r->decision_manager,
            'revue_le' => $r->revue_le?->toIso8601String(),
        ];
    }
}
