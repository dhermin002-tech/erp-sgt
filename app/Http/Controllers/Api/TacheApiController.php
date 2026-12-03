<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TacheApiResource;
use App\Models\Tache;
use App\Models\User;
use App\Services\GardeCloture;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TacheApiController extends Controller
{
    private const MESSAGE_CLOTURE = 'Clôture réservée au manager : aucun responsable de cette tâche n’est un agent IA.';

    public function index(Request $request): JsonResponse
    {
        $pagination = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'par_page' => ['sometimes', 'integer', 'between:1,100'],
            'projet' => ['sometimes', 'nullable', 'string', 'max:40'],
            'mes_taches_du' => ['sometimes', 'date_format:Y-m-d'],
            'echeances_a_venir' => ['sometimes', 'boolean'],
        ]);
        $page = (int) ($pagination['page'] ?? 1);
        $parPage = (int) ($pagination['par_page'] ?? 50);
        $user  = $request->user();
        $query = Tache::query()
            ->visiblePar($user)
            ->when($request->input('statut') === 'termine', fn ($q) => $q->whereNull('archived_at'),
                fn ($q) => $q->actives());

        if (isset($pagination['projet'])) {
            // PROJETS-001 : le filtre se résout vers projet_id (code, libellé ou alias).
            $query->where('projet_id', \App\Models\Projet::trouver($pagination['projet'])?->id ?? 0);
        }

        if (isset($pagination['mes_taches_du'])) {
            $query->whereDate('date_echeance', $pagination['mes_taches_du'])
                ->whereHas('responsables', fn ($responsables) => $responsables->where('users.id', $user->id));
        }

        $echeances = $request->boolean('echeances_a_venir');
        if ($echeances) {
            $query->where('date_echeance', '>=', today()->toDateString())->where('date_echeance', '<', today()->addDays(15)->toDateString());
        }

        if ($request->statut) {
            $query->where('statut', $request->statut);
        }
        if ($request->priorite) {
            $query->where('priorite', $request->priorite);
        }
        if ($request->site_id) {
            $query->where('site_id', $request->site_id);
        }
        if ($request->boolean('en_retard')) {
            $query->enRetard();
        }

        $parStatut = (clone $query)->toBase()
            ->select('statut')->selectRaw('COUNT(*) AS nombre')->groupBy('statut')
            ->pluck('nombre', 'statut')->map(fn ($nombre) => (int) $nombre);
        $total = $parStatut->sum();
        $taches = $query->with(['site:id,nom', 'createur:id,prenom,nom', 'responsables:id,prenom,nom,role', 'projetRattache:id,code,libelle,technique', 'sprint:id,numero,titre'])
            ->withCount(['sousTaches', 'sousTaches as sous_taches_terminees_count' => fn ($query) => $query->where('termine', true)])
            ->when($echeances, fn ($taches) => $taches->orderBy('date_echeance'))
            ->orderByDesc('created_at')->orderByDesc('id')->forPage($page, $parPage)->get();

        return response()->json([
            'data' => TacheApiResource::collection($taches),
            'meta' => [
                'total'      => $total,
                'page'       => $page,
                'par_page'   => $parPage,
                'derniere_page' => max(1, (int) ceil($total / $parPage)),
                'par_statut' => [
                    'nouveau'    => $parStatut->get('nouveau', 0),
                    'en_cours'   => $parStatut->get('en_cours', 0),
                    'en_attente' => $parStatut->get('en_attente', 0),
                    'en_arret'   => $parStatut->get('en_arret', 0),
                    'termine'    => $parStatut->get('termine', 0),
                ],
            ],
        ]);
    }

    public function show(Request $request, Tache $tache): JsonResponse
    {
        $this->authorizeAccess($request->user(), $tache);

        $tache->load(['site', 'createur', 'responsables', 'sousTaches', 'commentaires.user', 'projetRattache', 'sprint']);

        return response()->json(['data' => new TacheApiResource($tache)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titre'          => 'required|string|max:255',
            'projet'         => 'nullable|string|max:120',
            'projet_id'      => 'nullable|integer',
            'sprint_id'      => 'nullable|integer',
            'reajustement_id'=> 'nullable|integer',
            'description'    => 'nullable|string|max:5000',
            'responsables'   => 'required|array|min:1',
            'responsables.*' => 'exists:users,id',
            'site_id'        => 'nullable|exists:sites,id',
            'date_debut'     => 'nullable|date',
            'date_echeance'  => 'nullable|date|after_or_equal:date_debut',
            'statut'         => 'in:nouveau,en_cours,en_attente,en_arret,termine',
            'priorite'       => 'in:basse,normale,haute,urgente',
            'provisoire'     => 'sometimes|boolean',
        ]);

        // SEC-R10-001 : tâche provisoire (marqueur [PROVISOIRE-CAS-B] ou provisoire=true) jamais créée « termine » par un agent.
        $provisoire = $request->boolean('provisoire') || GardeCloture::porteMarqueur($data['description'] ?? null, $data['titre']);
        if (($data['statut'] ?? null) === 'termine') {
            GardeCloture::verifier($request->user(), $provisoire);
            $user = $request->user();
            abort_unless($user->isManager() || ($user->estCompteServiceAgent()
                && GardeCloture::contientAgent($data['responsables'])), 403,
                $user->estCompteServiceAgent() ? self::MESSAGE_CLOTURE : 'Seul le manager peut clôturer une tâche.');
        }

        // PROJETS-001 (R1) : projet obligatoire. Seule exception : application mobile déjà installée
        // (jeton « mobile », aucun projet envoyé) → préfixe du titre, sinon « Sans projet » à reclasser.
        $jeton = $request->user()->currentAccessToken();
        $mobileAncien = $jeton && method_exists($jeton, 'can') && $jeton->can('mobile')
            && empty($data['projet_id']) && trim((string) ($data['projet'] ?? '')) === '';
        $rattachement = app(\App\Services\RattachementTache::class)->pourCreation($request->user(), $data, $mobileAncien);

        $tache = new Tache([
            'titre'         => $data['titre'],
            'projet_id'     => $rattachement['projet_id'],
            'sprint_id'     => $rattachement['sprint_id'],
            'reajustement_id' => $rattachement['reajustement_id'],
            'description'   => $data['description'] ?? null,
            'createur_id'   => $request->user()->id,
            'site_id'       => $data['site_id'] ?? null,
            'date_debut'    => $data['date_debut'] ?? null,
            'date_echeance' => $data['date_echeance'] ?? null,
            'statut'        => $data['statut'] ?? 'nouveau',
            'priorite'      => $data['priorite'] ?? 'normale',
            'progression'   => 0,
        ]);
        $tache->est_provisoire = $provisoire; // hors $fillable (SEC-R10-001)
        $tache->save();

        $tache->affecter($data['responsables']);
        if ($rattachement['a_reclasser']) {
            \App\Services\TacheNotifier::notifierAReclasser($tache, $request->user());
        }

        // Notifie responsables + managers — même service que la création web,
        // pour que la cloche se déclenche aussi quand un agent IA crée une tâche.
        \App\Services\TacheNotifier::notifierCreation($tache, $request->user());

        $tache->load(['site', 'createur', 'responsables']);

        return response()->json([
            'message' => 'Tâche créée avec succès.',
            'data'    => new TacheApiResource($tache),
        ], 201);
    }

    public function update(Request $request, Tache $tache): JsonResponse
    {
        return DB::transaction(fn () => $this->mettreAJour(
            $request,
            Tache::query()->lockForUpdate()->findOrFail($tache->id),
        ));
    }

    private function mettreAJour(Request $request, Tache $tache): JsonResponse
    {
        $this->authorizeAccess($request->user(), $tache);

        $data = $request->validate([
            'titre'               => 'sometimes|string|max:255',
            'projet'              => 'sometimes|nullable|string|max:120',
            'projet_id'           => 'sometimes|nullable|integer',
            'sprint_id'           => 'sometimes|nullable|integer',
            'reajustement_id'     => 'sometimes|nullable|integer',
            'description'        => 'sometimes|nullable|string|max:5000',
            'priorite'           => ['sometimes', Rule::in(['basse','normale','haute','urgente'])],
            'statut'             => ['sometimes', Rule::in(['nouveau','en_cours','en_attente','en_arret','termine'])],
            'date_debut'         => 'sometimes|nullable|date',
            'date_echeance'      => 'sometimes|nullable|date',
            'site_id'            => 'sometimes|nullable|exists:sites,id',
            'responsables'       => 'sometimes|nullable|array',
            'responsables.*'     => 'exists:users,id',
            'responsables_codes' => 'sometimes|nullable|array',
            'responsables_codes.*'=> 'string',
        ]);

        $user = $request->user();
        GardeCloture::verifierStatut($user, $tache, $data['statut'] ?? null);
        if (($data['statut'] ?? null) === 'termine') {
            abort_unless($user->peutCloturer($tache), 403,
                $user->estCompteServiceAgent() ? self::MESSAGE_CLOTURE : 'Seul le manager peut clôturer une tâche.');
        }

        GardeCloture::verifierModification($user, $tache);

        // Résolution des codes agents en IDs
        if (isset($data['responsables_codes'])) {
            $codesInconnus = [];
            $idsAgents     = [];

            foreach ($data['responsables_codes'] as $code) {
                $agent = User::where('agent_code', $code)->first();
                if (! $agent) {
                    $codesInconnus[] = $code;
                } else {
                    $idsAgents[] = $agent->id;
                }
            }

            if ($codesInconnus) {
                return response()->json([
                    'message' => 'Code(s) agent inconnu(s) : ' . implode(', ', $codesInconnus),
                ], 422);
            }

            // Fusionner avec les responsables humains si fournis ensemble
            $data['responsables'] = array_merge($data['responsables'] ?? [], $idsAgents);
            unset($data['responsables_codes']);
        }

        if (GardeCloture::agentRestreint($user) && array_key_exists('responsables', $data)) {
            abort_unless(GardeCloture::contientAgent($data['responsables'] ?? []), 403, GardeCloture::MESSAGE_DERNIER_AGENT);
        }

        // PROJETS-001 : projet / sprint / réajustement via les règles R3, R4, R8 (le texte « projet » est une saisie résolue).
        $entreeProjet = array_intersect_key($data, array_flip(['projet', 'projet_id', 'sprint_id', 'reajustement_id']));
        if (array_key_exists('projet', $entreeProjet) && trim((string) $entreeProjet['projet']) === '') {
            unset($entreeProjet['projet']); // effacer le projet n'est plus possible : on l'ignore
        }
        $avant = $tache->only(['projet_id', 'projet', 'sprint_id']);
        $changement = app(\App\Services\RattachementTache::class)->pourModification($request->user(), $tache, $entreeProjet);

        // Mise à jour des champs scalaires
        $champs = ['titre','description','priorite','statut','date_debut','date_echeance','site_id'];
        $tache->update(array_merge(array_intersect_key($data, array_flip($champs)), $changement));
        if ($changement) {
            app(\App\Services\RattachementTache::class)->journaliser($request->user(), $tache, $avant);
        }

        // Plus d'archivage automatique sur "terminé" (cohérence avec le web) :
        // la tâche validée reste visible, l'archivage est une action distincte.

        // Sync responsables : clé présente = remplacement, absente = ne pas toucher
        if (array_key_exists('responsables', $data)) {
            $affectations = $tache->affecter($data['responsables'] ?? []);
            app(\App\Services\NotificationPush::class)->assignation($tache, $affectations['attached']);
        }

        $tache->load(['site', 'createur', 'responsables', 'sousTaches']);

        return response()->json([
            'success' => true,
            'message' => 'Tâche mise à jour avec succès.',
            'data'    => new TacheApiResource($tache),
        ]);
    }

    public function changerStatut(Request $request, Tache $tache): JsonResponse
    {
        $this->authorizeAccess($request->user(), $tache);

        $data = $request->validate([
            'statut' => ['required', Rule::in(['nouveau','en_cours','en_attente','en_arret','termine'])],
        ]);

        GardeCloture::verifierStatut($request->user(), $tache, $data['statut']); // SEC-R10-001, avant le contrôle D2
        if ($data['statut'] === 'termine') {
            abort_unless($request->user()->peutCloturer($tache), 403,
                $request->user()->estCompteServiceAgent() ? self::MESSAGE_CLOTURE : 'Seul le manager peut clôturer une tâche.');
        }
        // CP-A4 : contrôle « agent responsable » et écriture sous le même verrou que update (pas de course
        // avec le retrait simultané du dernier agent par le manager).
        $tache = DB::transaction(function () use ($request, $tache, $data) {
            $tache = Tache::query()->lockForUpdate()->findOrFail($tache->id);
            GardeCloture::verifierModification($request->user(), $tache);
            $tache->update(['statut' => $data['statut']]);

            return $tache;
        });

        // Plus d'archivage automatique sur "terminé" (cohérence avec le web).

        return response()->json([
            'ok'     => true,
            'statut' => $tache->statut,
            'libelle'=> Tache::libelleStatut($tache->statut),
        ]);
    }

    public function historique(Request $request, Tache $tache): JsonResponse
    {
        $this->authorizeAccess($request->user(), $tache);

        return response()->json($tache->historiqueStatuts()->with('acteur:id,prenom,nom')->latest('id')
            ->paginate(20)->through(fn ($changement) => [
                'id' => $changement->id,
                'ancien' => $changement->ancien,
                'nouveau' => $changement->nouveau,
                'acteur' => $changement->acteur?->nom_complet,
                'created_at' => $changement->created_at->toISOString(),
            ]));
    }

    public function sousTaches(Request $request, Tache $tache): JsonResponse
    {
        $this->authorizeAccess($request->user(), $tache);
        $tache->load('sousTaches');

        return response()->json([
            'data' => $tache->sousTaches->map(fn($st) => [
                'id'      => $st->id,
                'titre'   => $st->titre,
                'termine' => (bool) $st->termine,
                'ordre'   => $st->ordre,
            ]),
            'progression' => $tache->progression,
        ]);
    }

    public function majProgression(Request $request, Tache $tache): JsonResponse
    {
        $this->authorizeAccess($request->user(), $tache);

        $data = $request->validate([
            'progression' => 'required|integer|min:0|max:100',
        ]);

        $tache = DB::transaction(function () use ($request, $tache, $data) {
            $tache = Tache::query()->lockForUpdate()->findOrFail($tache->id);
            GardeCloture::verifierModification($request->user(), $tache);
            $tache->update(['progression' => $data['progression']]);

            return $tache;
        });

        return response()->json([
            'ok'          => true,
            'progression' => $tache->progression,
            'tache_id'    => $tache->id,
        ]);
    }

    /** SEC-R10-001 : levée du marquage provisoire depuis l'application mobile (manager humain, jeton « mobile »). */
    public function leverProvisoire(Request $request, Tache $tache): JsonResponse
    {
        $motif = $request->validate(['motif' => 'sometimes|nullable|string|max:1000'])['motif'] ?? null;
        GardeCloture::lever($request->user(), $tache, $motif);

        return response()->json(['ok' => true, 'est_provisoire' => (bool) $tache->fresh()->est_provisoire]);
    }

    public function destroy(Request $request, Tache $tache): JsonResponse
    {
        if (! $request->user()->peutOrchestrer()) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        GardeCloture::verifier($request->user(), (bool) $tache->est_provisoire);
        $user = $request->user();
        GardeCloture::verifierModification($user, $tache,
            'Suppression réservée au manager : aucun responsable de cette tâche n’est un agent IA.');

        $tache->delete();

        return response()->json(['message' => 'Tâche supprimée.'], 200);
    }

    private function authorizeAccess(User $user, Tache $tache): void
    {
        if ($user->voitToutesLesTaches()) return;

        $visible = $tache->responsables->contains($user->id)
            || $tache->createur_id === $user->id;

        abort_unless($visible, 403, 'Accès refusé.');
    }
}
