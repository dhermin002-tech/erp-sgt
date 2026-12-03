<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SousTache;
use App\Models\Tache;
use App\Services\GardeCloture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SousTacheApiController extends Controller
{
    public function store(Request $request, Tache $tache): JsonResponse
    {
        abort_unless(Auth::user()->canAccessTache($tache), 403);
        $request->validate(['titre' => 'required|string|max:255']);

        $st = $this->sousVerrou($tache, function (Tache $tache) use ($request) {
            $ordre = $tache->sousTaches()->max('ordre') + 1;

            return $tache->sousTaches()->create([
                'titre' => $request->titre,
                'ordre' => $ordre,
            ]);
        });

        return response()->json([
            'message' => 'Sous-tâche créée.',
            'data'    => ['id' => $st->id, 'titre' => $st->titre, 'termine' => false],
        ], 201);
    }

    public function toggle(Request $request, SousTache $sousTache): JsonResponse
    {
        abort_unless(Auth::user()->canAccessTache($sousTache->tache), 403);

        $tache = $this->sousVerrou($sousTache->tache, function (Tache $tache) use ($request, $sousTache) {
            // Vrai toggle : bascule l'état si 'termine' n'est pas fourni,
            // sinon applique la valeur explicite (compatibilité interface web + MCP).
            $nouvelEtat = $request->has('termine')
                ? $request->boolean('termine')
                : ! $sousTache->termine;

            $sousTache->update(['termine' => $nouvelEtat]);
            $tache->recalculerProgression();

            return $tache;
        });

        return response()->json([
            'ok'          => true,
            'termine'     => $sousTache->termine,
            'progression' => $tache->fresh()->progression,
        ]);
    }

    public function destroy(SousTache $sousTache): JsonResponse
    {
        $tache = $sousTache->tache;
        abort_unless(Auth::user()->canAccessTache($tache), 403);

        $tache = $this->sousVerrou($tache, function (Tache $tache) use ($sousTache) {
            $sousTache->delete();
            $tache->recalculerProgression();

            return $tache;
        });

        return response()->json(['ok' => true, 'progression' => $tache->fresh()->progression]);
    }

    /**
     * CP-A4 : contrôle « agent responsable » (décision du manager du 03/12) et écriture sous verrou de la tâche,
     * comme TacheApiController::update — pas de course avec le retrait simultané du dernier agent.
     */
    private function sousVerrou(Tache $tache, callable $ecriture): mixed
    {
        return DB::transaction(function () use ($tache, $ecriture) {
            $tache = Tache::query()->lockForUpdate()->findOrFail($tache->id);
            GardeCloture::verifierModification(Auth::user(), $tache);

            return $ecriture($tache);
        });
    }
}
