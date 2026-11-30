<?php

namespace App\Http\Controllers;

use App\Models\NoteProjet;
use App\Models\PointAttention;
use App\Models\Projet;
use App\Models\RevueDoyen;
use App\Services\RapportProjetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// RAPPORT-PROJETS-001 (SGT #390) — rubrique Rapport par projet.
class ProjetRapportController extends Controller
{
    public function __construct(private RapportProjetService $service) {}

    public function index(Request $request)
    {
        $portefeuille = $this->service->portefeuille($request->user());

        return view('rapports.projets.index', compact('portefeuille'));
    }

    public function show(Request $request, string $code)
    {
        $fiche = $this->service->fiche($request->user(), $code);
        abort_if($fiche === null, 404);

        return view('rapports.projets.show', compact('fiche'));
    }

    public function storeNote(Request $request, string $code)
    {
        $projet = $this->projetVisible($request, $code);
        $data = $request->validate([
            'contenu'  => 'required|string|max:5000',
            'tache_id' => ['nullable', 'integer', Rule::in($this->tachesVisibles($request, $projet->code))],
            'epinglee' => 'nullable|boolean',
        ]);

        NoteProjet::create([
            'projet_id' => $projet->id,
            'tache_id'  => $data['tache_id'] ?? null,
            'auteur_id' => $request->user()->id,
            'contenu'   => $data['contenu'],
            'epinglee'  => $request->user()->isManager() && $request->boolean('epinglee'),
        ]);

        return back()->with('success', 'Note ajoutée.');
    }

    public function destroyNote(Request $request, NoteProjet $note)
    {
        abort_unless($request->user()->isManager() || $note->auteur_id === $request->user()->id, 403);
        $note->delete();

        return back()->with('success', 'Note supprimée.');
    }

    public function storePoint(Request $request, string $code)
    {
        abort_unless($request->user()->isManager(), 403);
        $projet = $this->projetVisible($request, $code);
        $data = $request->validate([
            'gravite'  => ['required', Rule::in(config('projets.gravites'))],
            'libelle'  => 'required|string|max:255',
            'detail'   => 'nullable|string|max:5000',
            'tache_id' => ['nullable', 'integer', Rule::in($this->tachesVisibles($request, $projet->code))],
        ]);

        PointAttention::create([
            ...$data,
            'projet_id'   => $projet->id,
            'origine'     => 'manager',
            'signale_par' => $request->user()->id,
            'statut'      => 'ouvert',
        ]);

        return back()->with('success', "Point d'attention ajouté.");
    }

    public function leverPoint(Request $request, PointAttention $point)
    {
        abort_unless($request->user()->isManager(), 403);
        $data = $request->validate(['motif_levee' => 'nullable|string|max:2000']);
        abort_if($point->statut !== 'ouvert', 422, 'Point déjà levé.');
        $point->lever($request->user(), $data['motif_levee'] ?? null);

        return back()->with('success', "Point d'attention levé.");
    }

    public function deciderRevue(Request $request, RevueDoyen $revue)
    {
        abort_unless($request->user()->isManager(), 403);
        $data = $request->validate(['decision_manager' => ['required', Rule::in(config('projets.decisions'))]]);
        $revue->update(['decision_manager' => $data['decision_manager'], 'decision_le' => now()]);

        return back()->with('success', 'Décision enregistrée.');
    }

    private function projetVisible(Request $request, string $code): Projet
    {
        $projet = Projet::where('code', Projet::cle($code))->first();
        abort_if($projet === null, 404);
        // G2 C4 : même règle que la lecture (chef de projet ou responsable d'une tâche), jamais le créateur seul.
        abort_if(! $request->user()->isManager()
            && ! Projet::reels()->visiblesPar($request->user())->whereKey($projet->id)->exists(), 404);

        return $projet;
    }

    private function tachesVisibles(Request $request, string $code): array
    {
        return $this->service->taches($request->user())
            ->filter(fn ($t) => Projet::cleTache($t) === $code)->pluck('id')->all();
    }
}
