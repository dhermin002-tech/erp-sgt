<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TacheApiResource;
use App\Models\Tache;
use App\Http\Resources\PageParite;
use Illuminate\Http\Request;

class ArchivesApiController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->validate([
            'projet' => 'sometimes|string|max:40',
            'responsable_id' => 'sometimes|integer|min:1',
            'q' => 'sometimes|string|max:255',
        ]);

        $page = Tache::historique()->visiblePar($request->user())
            ->with(['responsables', 'site', 'createur'])
            ->when($filtres['projet'] ?? null, fn ($query, $projet) => $query->where('projet', $projet))
            ->when($filtres['responsable_id'] ?? null, fn ($query, $id) => $query
                ->whereHas('responsables', fn ($responsables) => $responsables->whereKey($id)))
            ->when(isset($filtres['q']), fn ($query) => $query->where(fn ($recherche) => $recherche
                ->where('titre', 'like', '%'.$filtres['q'].'%')
                ->orWhere('description', 'like', '%'.$filtres['q'].'%')))
            ->latest('updated_at')->orderByDesc('id')->paginate(20);

        return PageParite::ressources($page, TacheApiResource::class, $request);
    }

    public function archiver(Request $request, Tache $tache)
    {
        abort_unless($request->user()->canAccessTache($tache), 403);
        // AUD-001 : une tâche non terminée d'un sprint ne s'archive pas (contournement de R6), sauf par le manager.
        abort_if($tache->sprint_id && $tache->statut !== 'termine' && ! $request->user()->isManager(), 422,
            'Cette tâche appartient à un sprint et n’est pas terminée : terminez-la ou demandez un réajustement (report).');
        // SEC-R10-001 : mise à jour directe en base (sans observateur) → garde explicite.
        \App\Services\GardeCloture::verifier($request->user(), (bool) $tache->est_provisoire && ! $tache->archived_at);
        $user = $request->user();
        abort_if($user->estCompteServiceAgent() && ! $user->peutCloturer($tache), 403,
            'Archivage réservé au manager : aucun responsable de cette tâche n’est un agent IA.');

        $tache->newQuery()->whereKey($tache->id)->whereNull('archived_at')
            ->update(['archived_at' => now()]);
        app(\App\Services\SynchroMobile::class)->toucherTache($tache); // AUD-007

        return response()->noContent();
    }

    public function restaurer(Request $request, Tache $tache)
    {
        abort_unless($request->user()->canAccessTache($tache), 403);
        abort_if($request->user()->isAgentIa(), 403);
        \Illuminate\Support\Facades\DB::transaction(function () use ($tache): void {
            $historique = Tache::query()->lockForUpdate()->findOrFail($tache->id);
            abort_unless($historique->archived_at || in_array($historique->statut, Tache::STATUTS_TERMINAUX, true), 409);
            $historique->update(['statut' => 'nouveau', 'archived_at' => null]);
        });

        return response()->noContent();
    }
}
