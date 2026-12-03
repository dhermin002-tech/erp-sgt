<?php

namespace App\Services;

use App\Models\NoteProjet;
use App\Models\PointAttention;
use App\Models\Projet;
use App\Models\ProjetInstantane;
use App\Models\RapportAgent;
use App\Models\RevueDoyen;
use App\Models\SousTache;
use App\Models\Tache;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// RAPPORT-PROJETS-001 (SGT #390) — synthèse par projet : avancement par grand titre
// (une tâche = un grand titre), portefeuille, fiche, instantané et rapport du soir.
class RapportProjetService
{
    /** Avancement d'un grand titre ; null = exclu du calcul (en arrêt). */
    public function progressionTache(Tache $t): ?int
    {
        if ($t->statut === 'termine' || $t->archived_at !== null) {
            return 100;
        }
        if ($t->statut === 'en_arret') {
            return null;
        }
        $total = (int) ($t->sous_taches_count ?? 0);
        if ($total > 0) {
            return (int) round(((int) $t->sous_taches_terminees_count) / $total * 100);
        }

        return max(0, min(100, (int) $t->progression));
    }

    public function estTerminee(Tache $t): bool
    {
        return $t->statut === 'termine' || $t->archived_at !== null;
    }

    public function estEnRetard(Tache $t, CarbonImmutable $aujourdhui): bool
    {
        return ! $this->estTerminee($t) && $t->statut !== 'en_arret'
            && $t->date_echeance && $t->date_echeance->format('Y-m-d') < $aujourdhui->format('Y-m-d');
    }

    public function estFigee(Tache $t, CarbonImmutable $maintenant): bool
    {
        return ! $this->estTerminee($t) && $t->updated_at
            && $t->updated_at->lt($maintenant->subDays(config('projets.jours_figee')));
    }

    /** Tâches visibles (toutes si $user null) avec compteurs de sous-tâches, en une requête. */
    public function taches(?User $user): Collection
    {
        $q = Tache::query()->with('projetRattache:id,code,libelle,technique')
            ->withCount(['sousTaches', 'sousTaches as sous_taches_terminees_count' => fn ($s) => $s->where('termine', true)]);
        if ($user) {
            $q->visiblePar($user);
        }

        return $q->get(['id', 'titre', 'projet', 'projet_id', 'sprint_id', 'reajustement_id', 'statut', 'progression', 'priorite',
            'date_debut', 'date_echeance', 'archived_at', 'terminee_at', 'updated_at', 'createur_id']);
    }

    /** Indicateurs d'un ensemble de grands titres. */
    public function stats(Collection $taches): array
    {
        $poids = config('projets.poids');
        $now = CarbonImmutable::now(config('projets.fuseau'));
        $somme = 0;
        $poidsTotal = 0;
        foreach ($taches as $t) {
            $p = $this->progressionTache($t);
            if ($p === null) {
                continue;
            }
            $w = $poids[$t->priorite] ?? 2;
            $somme += $p * $w;
            $poidsTotal += $w;
        }

        return [
            'avancement'   => $poidsTotal > 0 ? (int) round($somme / $poidsTotal) : 0,
            'nb_taches'    => $taches->count(),
            'nb_terminees' => $taches->filter(fn ($t) => $this->estTerminee($t))->count(),
            'nb_en_retard' => $taches->filter(fn ($t) => $this->estEnRetard($t, $now))->count(),
            'nb_figees'    => $taches->filter(fn ($t) => $this->estFigee($t, $now))->count(),
            'nb_en_arret'  => $taches->where('statut', 'en_arret')->count(),
            'derniere_activite' => $taches->max('updated_at'),
        ];
    }

    /** Portefeuille : une entrée par projet visible, triée par activité récente. */
    public function portefeuille(User $user): Collection
    {
        $groupes = $this->taches($user)->groupBy(fn ($t) => Projet::cleTache($t));
        if (! $user->voitToutesLesTaches()) {
            // PROJETS-001 (sécurité S1) : projet visible du chef de projet et des responsables de ses tâches seulement.
            $groupes = $groupes->toBase()->only(Projet::reels()->visiblesPar($user)->pluck('code')->all());
        }
        $projets = Projet::whereIn('code', $groupes->keys())->get()->keyBy('code');
        $ids = $projets->pluck('id');

        $points = PointAttention::ouverts()->whereIn('projet_id', $ids)
            ->selectRaw('projet_id, gravite, COUNT(*) as n')->groupBy('projet_id', 'gravite')->get()
            ->groupBy('projet_id');

        $revues = collect();
        if ($user->voitToutesLesTaches()) {
            $dernieres = RevueDoyen::whereIn('projet_id', $ids)->selectRaw('MAX(id) as id')->groupBy('projet_id')->pluck('id');
            $revues = RevueDoyen::whereIn('id', $dernieres)->get()->keyBy('projet_id');
        }

        return $groupes->map(function (Collection $taches, string $code) use ($projets, $points, $revues) {
            $projet = $projets->get($code);
            $pts = $projet ? ($points->get($projet->id) ?? collect()) : collect();

            return [
                'code'          => $code,
                'libelle'       => $projet?->libelle ?? ($taches->first()->projet ?: 'Sans projet'),
                'projet'        => $projet,
                'stats'         => $this->stats($taches),
                'points_ouverts'=> (int) $pts->sum('n'),
                'nb_p0'         => (int) $pts->where('gravite', 'P0')->sum('n'),
                'derniere_revue'=> $projet ? $revues->get($projet->id) : null,
            ];
        })->sortBy([
            // Ce qui est en rouge d'abord : P0, retards, points ouverts, puis activité récente.
            fn ($a, $b) => $b['nb_p0'] <=> $a['nb_p0'],
            fn ($a, $b) => $b['stats']['nb_en_retard'] <=> $a['stats']['nb_en_retard'],
            fn ($a, $b) => $b['points_ouverts'] <=> $a['points_ouverts'],
            fn ($a, $b) => ($b['stats']['derniere_activite']?->timestamp ?? 0) <=> ($a['stats']['derniere_activite']?->timestamp ?? 0),
        ])->values();
    }

    /** Fiche d'un projet pour un utilisateur ; null si rien de visible. */
    public function fiche(User $user, string $code): ?array
    {
        $code = Projet::cle($code);
        if (! $user->voitToutesLesTaches() && ! Projet::reels()->visiblesPar($user)->where('code', $code)->exists()) {
            return null; // même 404 qu'un projet inconnu (E2)
        }
        $taches = $this->taches($user)->filter(fn ($t) => Projet::cleTache($t) === $code)->values();
        $projet = Projet::where('code', $code)->first();

        if ($taches->isEmpty() && ! ($user->voitToutesLesTaches() && $projet)) {
            return null;
        }

        $ids = $taches->pluck('id');
        $taches->load(['sousTaches' => fn ($q) => $q->orderBy('ordre'), 'responsables']);
        $taches->loadCount('commentaires');

        $poidsPrio = ['urgente' => 0, 'haute' => 1, 'normale' => 2, 'basse' => 3];
        $grandsTitres = $taches->map(fn ($t) => [
            'tache'       => $t,
            'progression' => $this->progressionTache($t),
            'terminee'    => $this->estTerminee($t),
            'en_retard'   => $this->estEnRetard($t, CarbonImmutable::now(config('projets.fuseau'))),
            'figee'       => $this->estFigee($t, CarbonImmutable::now(config('projets.fuseau'))),
        ])->sortBy(fn ($g) => [(int) $g['terminee'], $poidsPrio[$g['tache']->priorite] ?? 2, $g['tache']->date_echeance?->format('Y-m-d') ?? '9999'])->values();

        $revuesParTache = collect();
        $revues = collect();
        if ($user->voitToutesLesTaches() && $projet) {
            $revues = $projet->revues()->with(['tache:id,titre', 'auteur:id,nom,prenom'])->orderByDesc('revue_le')->get();
            $revuesParTache = $revues->whereNotNull('tache_id')->groupBy('tache_id');
        }

        // Les rapports d'agents portent le libellé saisi : on les rattache par toutes les variantes connues.
        $libelles = collect([$code, $projet?->libelle])->merge($projet?->alias ?? [])
            ->merge($taches->pluck('projet'))->filter()->unique()->values()->all();
        // Rapports d'évolution et rapports d'agents : manager seul (ils citent des tâches et des revues
        // que le membre ne voit pas). Le membre dispose des indicateurs agrégés et de l'évolution.
        $rapports = $user->voitToutesLesTaches()
            ? RapportAgent::whereIn('projet', $libelles)->orderByDesc('created_at')->limit(30)->get()
            : collect();

        return [
            'code'         => $code,
            'libelle'      => $projet?->libelle ?? ($taches->first()?->projet ?: 'Sans projet'),
            'projet'       => $projet,
            'stats'        => $this->stats($taches),
            'grands_titres'=> $grandsTitres,
            'revues'       => $revues,
            'revues_par_tache' => $revuesParTache,
            'points'       => $projet ? $projet->points()->with(['tache:id,titre', 'signaleur:id,nom,prenom', 'leveur:id,nom,prenom'])
                ->where(fn ($q) => $q->whereNull('tache_id')->orWhereIn('tache_id', $ids))
                ->orderByRaw("CASE WHEN statut = 'ouvert' THEN 0 ELSE 1 END")->orderBy('gravite')->orderByDesc('created_at')->get() : collect(),
            'notes'        => $projet ? $projet->notes()->with(['auteur:id,nom,prenom', 'tache:id,titre'])
                ->where(fn ($q) => $q->whereNull('tache_id')->orWhereIn('tache_id', $ids))
                ->orderByDesc('epinglee')->orderByDesc('created_at')->get() : collect(),
            'syntheses'    => $rapports->where('type', 'synthese')->values(),
            'rapports'     => $rapports->where('type', '!=', 'synthese')->values(),
            'evolution'    => $projet ? $projet->instantanes()->orderByDesc('jour')->limit(30)->get()->sortBy('jour')->values() : collect(),
        ];
    }

    /** Crée ou complète le référentiel à partir des libellés réellement saisis. */
    public function synchroniserProjets(): int
    {
        $n = 0;
        Tache::withTrashed()->get(['projet', 'titre'])
            ->map(fn ($t) => Projet::libelleDe($t->projet, $t->titre))->unique()
            ->each(function ($libelle) use (&$n) {
                $n += Projet::synchroniser($libelle)->wasRecentlyCreated ? 1 : 0;
            });

        return $n;
    }

    /**
     * Instantané du jour + rapport d'évolution chiffré pour chaque projet.
     * Relançable : upsert sur (projet_id, jour) et un seul rapport par projet et par jour.
     */
    public function rapportDuSoir(?CarbonImmutable $jour = null): array
    {
        $fuseau = config('projets.fuseau');
        $jour = ($jour ?? CarbonImmutable::now($fuseau))->setTimezone($fuseau)->startOfDay();
        $debut = $jour->utc();
        $fin = $jour->endOfDay()->utc();

        // PROJETS-001 : plus de création implicite de projet (R1) ; les tâches portent projet_id.
        $groupes = $this->taches(null)->groupBy(fn ($t) => Projet::cleTache($t));
        $projets = Projet::whereIn('code', $groupes->keys())->get()->keyBy('code');
        $auteur = User::where('agent_code', 'project-agent')->first() ?? User::where('role', 'manager')->orderBy('id')->first();

        $bilan = ['instantanes' => 0, 'syntheses' => 0];
        foreach ($groupes as $code => $taches) {
            $projet = $projets->get($code);
            if (! $projet) {
                continue;
            }
            $s = $this->stats($taches);
            $ouverts = $projet->points()->ouverts()->get(['gravite']);

            ProjetInstantane::upsert([[
                'projet_id' => $projet->id, 'jour' => $jour->format('Y-m-d'),
                'avancement' => $s['avancement'], 'nb_taches' => $s['nb_taches'],
                'nb_terminees' => $s['nb_terminees'], 'nb_en_retard' => $s['nb_en_retard'],
                'nb_points_ouverts' => $ouverts->count(), 'nb_p0' => $ouverts->where('gravite', 'P0')->count(),
                'calcule_le' => now(),
            ]], ['projet_id', 'jour'], ['avancement', 'nb_taches', 'nb_terminees', 'nb_en_retard', 'nb_points_ouverts', 'nb_p0', 'calcule_le']);
            $bilan['instantanes']++;

            $ids = $taches->pluck('id');
            $terminees = $taches->filter(fn ($t) => $t->terminee_at && $t->terminee_at->between($debut, $fin));
            $cochees = SousTache::whereIn('tache_id', $ids)->where('termine', true)->whereBetween('updated_at', [$debut, $fin])->with('tache:id,titre')->get();
            $revues = $projet->revues()->whereBetween('created_at', [$debut, $fin])->get();
            $nouveauxPoints = $projet->points()->whereBetween('created_at', [$debut, $fin])->get();
            $leves = $projet->points()->whereBetween('leve_le', [$debut, $fin])->get();
            $notes = NoteProjet::where('projet_id', $projet->id)->whereBetween('created_at', [$debut, $fin])->count();

            $activite = $terminees->count() + $cochees->count() + $revues->count() + $nouveauxPoints->count() + $leves->count() + $notes;
            if ($activite === 0 || ! $auteur) {
                continue;
            }

            $veille = $projet->instantanes()->where('jour', '<', $jour->format('Y-m-d'))->orderByDesc('jour')->first();
            $ecart = $veille ? $s['avancement'] - $veille->avancement : null;

            $md = "**Avancement** : {$s['avancement']} %"
                . ($ecart !== null ? ' (' . ($ecart >= 0 ? '+' : '') . "$ecart pt depuis le " . $veille->jour->format('d/m') . ')' : '')
                . " · {$s['nb_terminees']}/{$s['nb_taches']} grands titres terminés · {$s['nb_en_retard']} en retard · "
                . $ouverts->count() . ' point(s) d\'attention ouvert(s)' . ($ouverts->where('gravite', 'P0')->count() ? ' dont ' . $ouverts->where('gravite', 'P0')->count() . ' P0' : '') . "\n\n";
            if ($terminees->isNotEmpty()) {
                $md .= "### Grands titres terminés\n" . $terminees->map(fn ($t) => "- #{$t->id} {$t->titre}")->implode("\n") . "\n\n";
            }
            if ($cochees->isNotEmpty()) {
                $md .= "### Étapes réalisées\n" . $cochees->map(fn ($c) => "- #{$c->tache_id} · {$c->titre}")->implode("\n") . "\n\n";
            }
            if ($revues->isNotEmpty()) {
                $md .= "### Revues des doyens\n" . $revues->map(fn ($r) => "- {$r->libelleDoyen()} ({$r->libelleDomaine()}) : " . $r->libelleVerdict() . ($r->score !== null ? " — {$r->score}/100" : ''))->implode("\n") . "\n\n";
            }
            if ($nouveauxPoints->isNotEmpty() || $leves->isNotEmpty()) {
                $md .= "### Points d'attention\n"
                    . $nouveauxPoints->map(fn ($p) => "- Nouveau [{$p->gravite}] {$p->libelle}")->implode("\n")
                    . ($nouveauxPoints->isNotEmpty() && $leves->isNotEmpty() ? "\n" : '')
                    . $leves->map(fn ($p) => "- Levé [{$p->gravite}] {$p->libelle}")->implode("\n") . "\n\n";
            }
            if ($notes) {
                $md .= "### Notes\n- $notes note(s) ajoutée(s)\n";
            }

            RapportAgent::updateOrCreate(
                ['projet' => $code, 'type' => 'synthese', 'titre' => "Rapport d'évolution du " . $jour->format('d/m/Y')],
                ['user_id' => $auteur->id, 'contenu' => trim($md),
                    'statut' => $ouverts->where('gravite', 'P0')->count() ? 'warning' : 'info',
                    'meta' => ['jour' => $jour->format('Y-m-d'), 'avancement' => $s['avancement'], 'ecart' => $ecart, 'genere_par' => 'sgt:rapport-projets-soir']]
            );
            $bilan['syntheses']++;
        }

        return $bilan;
    }
}
