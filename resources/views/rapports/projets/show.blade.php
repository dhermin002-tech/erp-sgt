@extends('layouts.app')
@section('title', 'Rapport — ' . $fiche['libelle'])
@include('projets._styles')

@php
    $s = $fiche['stats'];
    $estManager = auth()->user()->isManager();
    $fuseau = config('projets.fuseau');
    $derniereSynthese = $fiche['syntheses']->first();
    $ouverts = $fiche['points']->where('statut', 'ouvert');
    $statuts = ['nouveau' => 'Nouveau', 'en_cours' => 'En cours', 'en_attente' => 'En attente', 'en_arret' => 'En arrêt', 'termine' => 'Terminé'];
@endphp

@section('content')
<div class="rp-impression-entete" aria-hidden="true">
    <img src="{{ asset('images/logo-kaytech-480.png') }}" alt="" style="height:60px;width:auto">
    <div><strong>KAY TECHNOLOGIE GABON — SGT</strong><br>Rapport du projet {{ $fiche['libelle'] }} · imprimé le {{ now()->timezone('Africa/Libreville')->format('d/m/Y à H:i') }}</div>
</div>
@include('projets._entete')
@php $fmt = fn ($n) => number_format((int) $n, 0, ',', ' '); @endphp

@if($sprintCourant)
<div class="pj-carte" style="border-left:4px solid var(--st-progress)">
    <div class="pj-ligne" style="justify-content:space-between">
        <h3>Sprint en cours · S{{ $sprintCourant->numero }} · {{ $sprintCourant->titre }}</h3>
        @include('partials.pastille_etat', ['domaine' => 'sprint', 'valeur' => $sprintCourant->statut])
    </div>
    @php $pctSprint = $sprintCourant->taches_count ? (int) round($sprintCourant->taches_terminees_count / $sprintCourant->taches_count * 100) : 0; @endphp
    <div class="rp-barre fin {{ $pctSprint >= 100 ? 'ok' : '' }}" style="margin:.5rem 0 .35rem"><span style="width:{{ $pctSprint }}%"></span></div>
    <div class="pj-ligne">
        <span>{{ $sprintCourant->taches_terminees_count }}/{{ $sprintCourant->taches_count }} tâches</span>
        @if($sprintCourant->date_fin_prevue)<span>Fin prévue le {{ $sprintCourant->date_fin_prevue->format('d/m/Y') }}</span>@endif
        <a href="{{ route('projets.sprints', $projetModele) }}" class="rp-lien">Voir le sprint</a>
    </div>
</div>
@elseif(! $projetModele->technique)
<p class="rp-vide">Aucun sprint en cours. <a href="{{ route('projets.sprints', $projetModele) }}" class="rp-lien">Voir les sprints</a></p>
@endif

@if($compteurs['raj_a_decider'])
<div class="pj-bandeau">
    <span><i class="bi bi-hourglass-split"></i> {{ $compteurs['raj_a_decider'] }} réajustement{{ $compteurs['raj_a_decider'] > 1 ? 's' : '' }} à décider</span>
    <a href="{{ route('projets.reajustements', [$projetModele, 'statut' => 'propose']) }}" class="pj-btn">Voir</a>
</div>
@endif

<div class="rp-kpis" id="synthese">
    <div class="rp-kpi"><span>Avancement</span><b>{{ $s['avancement'] }} %</b>
        <div class="rp-barre fin {{ $s['avancement'] >= 100 ? 'ok' : '' }}" style="margin-top:.4rem"><span style="width:{{ $s['avancement'] }}%"></span></div></div>
    <div class="rp-kpi"><span>Terminés</span><b>{{ $s['nb_terminees'] }}/{{ $s['nb_taches'] }}</b></div>
    <div class="rp-kpi"><span>En retard</span><b class="{{ $s['nb_en_retard'] ? 'rp-rouge' : '' }}">{{ $s['nb_en_retard'] }}</b></div>
    <div class="rp-kpi"><span>Sans activité &gt; {{ config('projets.jours_figee') }} j</span><b>{{ $s['nb_figees'] }}</b></div>
    <div class="rp-kpi"><span>Points ouverts</span><b class="{{ $ouverts->where('gravite','P0')->count() ? 'rp-rouge' : '' }}">{{ $ouverts->count() }}</b></div>
</div>

@if(! $projetModele->technique && ($projetModele->objectif || $projetModele->date_debut || $projetModele->depot_git || $estManager))
<details class="rp-section" open>
    <summary><h2><i class="bi bi-card-text" aria-hidden="true"></i> Fiche d'identité</h2></summary>
    <dl class="pj-ligne" style="display:grid;grid-template-columns:minmax(120px,auto) 1fr;gap:.35rem 1rem;margin-top:.6rem">
        @if($projetModele->objectif)<dt>Objectif</dt><dd style="margin:0;white-space:pre-line">{{ $projetModele->objectif }}</dd>@endif
        <dt>Dates</dt><dd style="margin:0">@if($projetModele->date_debut || $projetModele->date_cible)Début {{ $projetModele->date_debut?->format('d/m/Y') ?? '…' }} · Cible {{ $projetModele->date_cible?->format('d/m/Y') ?? '…' }}@else<span class="rp-meta">Dates à planifier</span>@endif @if($projetModele->date_livraison) · Livré le {{ $projetModele->date_livraison->format('d/m/Y') }}@endif</dd>
        @if($projetModele->mode_gouvernance)<dt>Gouvernance</dt><dd style="margin:0">Mode {{ $projetModele->mode_gouvernance === 'A' ? 'A (complet)' : 'B (allégé)' }}</dd>@endif
        @if($impactDelai)<dt>Réajustements</dt><dd style="margin:0">Délai {{ $impactDelai > 0 ? '+' : '' }}{{ $impactDelai }} j (acceptés)</dd>@endif
        @if($estManager)
            <dt>Budget</dt><dd style="margin:0">
                @if($projetModele->budget_fcfa !== null)
                    Budget initial {{ $fmt($projetModele->budget_fcfa) }} FCFA
                    @if($impactBudget) · révisé {{ $fmt($projetModele->budget_fcfa + $impactBudget) }} FCFA ({{ $impactBudget > 0 ? '+' : '' }}{{ $fmt($impactBudget) }} FCFA par réajustements acceptés) @endif
                @else Non défini @endif
            </dd>
            @if($projetModele->depot_git)<dt>Dépôt</dt><dd style="margin:0"><a href="{{ $projetModele->depot_git }}" rel="noopener noreferrer" target="_blank">{{ $projetModele->depot_git }}</a></dd>@endif
        @endif
        @if($projetModele->url_production)<dt>Production</dt><dd style="margin:0"><a href="{{ $projetModele->url_production }}" rel="noopener noreferrer" target="_blank">{{ $projetModele->url_production }}</a></dd>@endif
    </dl>
</details>
@endif

@if($estManager)
<section class="rp-section">
    <h2><i class="bi bi-journal-text"></i> Dernier rapport d'évolution</h2>
    @if($derniereSynthese)
        <div class="rp-meta" style="margin-bottom:.4rem">{{ $derniereSynthese->titre }}</div>
        <div class="rp-repli" data-repli>
            <div class="sgt-md rp-repli-contenu">{!! \App\Support\Markdown::html($derniereSynthese->contenu) !!}</div>
            <button type="button" class="rp-btn discret rp-repli-bouton" hidden data-repli-bouton>Lire la suite</button>
        </div>
    @else
        <p class="rp-vide">Le prochain rapport d'évolution est produit chaque soir à 21 h 00 (heure de Libreville), dès qu'il y a eu de l'activité sur le projet.</p>
    @endif
</section>
@endif

<section class="rp-section" id="grands-titres">
    <h2><i class="bi bi-list-ol"></i> Grands titres et avancement</h2>
    @forelse($fiche['grands_titres'] as $g)
        @php $t = $g['tache']; $revuesTache = $fiche['revues_par_tache']->get($t->id, collect()); @endphp
        <details class="rp-titre">
            <summary>
                <div class="rp-titre-nom">
                    #{{ $t->id }} {{ $t->titre }}
                    <small>
                        {{ $statuts[$t->statut] ?? $t->statut }} · priorité {{ $t->priorite }}
                        @if($t->date_echeance) · échéance {{ $t->date_echeance->format('d/m/Y') }}@endif
                        @if($g['en_retard']) · <span class="rp-rouge">en retard</span>@endif
                        @if($g['figee']) · sans activité depuis {{ $t->updated_at->timezone($fuseau)->format('d/m/Y') }}@endif
                        @if($t->sous_taches_count) · {{ $t->sous_taches_terminees_count }}/{{ $t->sous_taches_count }} étapes @endif
                    </small>
                </div>
                <div class="rp-barre fin {{ $g['progression'] === 100 ? 'ok' : '' }}" aria-hidden="true"><span style="width:{{ $g['progression'] ?? 0 }}%"></span></div>
                <div class="rp-titre-pct">{{ $g['progression'] === null ? '—' : $g['progression'] . ' %' }}</div>
            </summary>
            <div class="rp-titre-corps">
                @if($t->sousTaches->isNotEmpty())
                <div>
                    <p class="rp-sous">Étapes</p>
                    <ul class="rp-liste">
                        @foreach($t->sousTaches as $st)
                            <li><i class="bi {{ $st->termine ? 'bi-check-circle-fill fait' : 'bi-circle afaire' }}" aria-hidden="true"></i><span class="rp-sr">{{ $st->termine ? 'Fait :' : 'À faire :' }}</span> {{ $st->titre }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif
                @if($revuesTache->isNotEmpty())
                <div>
                    <p class="rp-sous">Revues des doyens sur ce titre</p>
                    @foreach($revuesTache as $r)
                        <div><span class="rp-badge {{ $r->tonVerdict() }}">{{ $r->libelleVerdict() }}@if($r->score !== null) · {{ $r->score }}/100 @endif</span> {{ $r->libelleDoyen() }} — {{ $r->revue_le->timezone($fuseau)->format('d/m/Y') }}</div>
                    @endforeach
                </div>
                @endif
                <div class="rp-meta">
                    Responsables : {{ $t->responsables->map(fn($u) => $u->nom_complet)->implode(', ') ?: '—' }}
                    · {{ $t->commentaires_count }} commentaire(s)
                    · <a href="{{ route('taches.show', $t) }}">Ouvrir la tâche</a>
                </div>
            </div>
        </details>
    @empty
        <p class="rp-vide">Aucun grand titre.</p>
    @endforelse
</section>

@if($estManager)
<section class="rp-section" id="revues">
    <h2><i class="bi bi-award"></i> Revues des doyens</h2>
    @forelse($fiche['revues'] as $r)
        <details class="rp-revue">
            <summary>
                <span class="rp-badge {{ $r->tonVerdict() }}">{{ $r->libelleVerdict() }}</span>
                @if($r->score !== null)<b>{{ $r->score }}/100</b>@endif
                <span><b>{{ $r->libelleDoyen() }}</b> · {{ $r->libelleDomaine() }}</span>
                <span class="rp-meta">{{ $r->revue_le->timezone($fuseau)->format('d/m/Y H:i') }}@if($r->tache) · #{{ $r->tache->id }} {{ \Illuminate\Support\Str::limit($r->tache->titre, 50) }}@endif</span>
                @if($r->decision_manager)<span class="rp-badge neutre">Manager : {{ \App\Models\RevueDoyen::LIBELLES_DECISION[$r->decision_manager] ?? $r->decision_manager }}</span>@endif
            </summary>
            <div class="rp-revue-corps">
                @if($r->points_valides)<h3>Points validés</h3><div class="sgt-md">{!! \App\Support\Markdown::html($r->points_valides) !!}</div>@endif
                @if($r->risques)<h3>Risques identifiés</h3><div class="sgt-md">{!! \App\Support\Markdown::html($r->risques) !!}</div>@endif
                @if($r->corrections)<h3>Corrections demandées</h3><div class="sgt-md">{!! \App\Support\Markdown::html($r->corrections) !!}</div>@endif
                @if($r->contenu)<h3>Rapport détaillé</h3><div class="sgt-md">{!! \App\Support\Markdown::html($r->contenu) !!}</div>@endif
                @if($r->source)<p class="rp-meta">Source : {{ $r->source }}</p>@endif
                <form method="POST" action="{{ route('rapports.revues.decider', $r) }}" class="rp-form">
                    @csrf @method('PATCH')
                    <label class="rp-meta" for="decision-{{ $r->id }}">Décision du manager</label>
                    <select name="decision_manager" id="decision-{{ $r->id }}">
                        @foreach(\App\Models\RevueDoyen::LIBELLES_DECISION as $v => $l)
                            <option value="{{ $v }}" @selected($r->decision_manager === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <button class="rp-btn discret" type="submit">Enregistrer</button>
                </form>
            </div>
        </details>
    @empty
        <p class="rp-vide">Aucune revue de doyen enregistrée pour ce projet.</p>
    @endforelse
</section>
@endif

<section class="rp-section" id="points">
    <h2><i class="bi bi-exclamation-triangle"></i> Points d'attention</h2>
    @forelse($fiche['points'] as $p)
        <div class="rp-ligne {{ $p->statut !== 'ouvert' ? 'levee' : '' }}">
            <span class="rp-badge {{ strtolower($p->gravite) }}">{{ $p->gravite }}</span>
            <div class="rp-ligne-texte">
                <div><b>{{ $p->libelle }}</b> @if($p->statut !== 'ouvert')<span class="rp-badge ok">Levé</span>@endif</div>
                @if($p->detail && ($estManager || ! $p->revue_id))<div>{{ $p->detail }}</div>@endif
                <div class="rp-meta">
                    {{ ucfirst($p->origine) }}@if($p->signaleur) · {{ $p->signaleur->nom_complet }}@endif
                    · {{ $p->created_at->timezone($fuseau)->format('d/m/Y') }}
                    @if($p->tache) · #{{ $p->tache->id }} @endif
                    @if($p->leve_le) · levé le {{ $p->leve_le->timezone($fuseau)->format('d/m/Y') }}@if($p->motif_levee) : {{ $p->motif_levee }}@endif @endif
                </div>
            </div>
            @if($estManager && $p->statut === 'ouvert')
                <form method="POST" action="{{ route('rapports.points.lever', $p) }}">
                    @csrf @method('PATCH')
                    <button class="rp-btn discret" type="submit" title="Lever ce point">Lever</button>
                </form>
            @endif
        </div>
    @empty
        <p class="rp-vide">Aucun point d'attention.</p>
    @endforelse

    @if($estManager && $fiche['projet'])
    <form method="POST" action="{{ route('rapports.points.store', $fiche['code']) }}" class="rp-form">
        @csrf
        <select name="gravite" aria-label="Gravité">
            @foreach(config('projets.gravites') as $gv)<option value="{{ $gv }}" @selected($gv === 'P2')>{{ $gv }}</option>@endforeach
        </select>
        <input type="text" name="libelle" maxlength="255" required placeholder="Nouveau point d'attention" aria-label="Libellé du point">
        <button class="rp-btn" type="submit"><i class="bi bi-plus"></i> Ajouter</button>
    </form>
    @endif
</section>

<section class="rp-section" id="notes">
    <h2><i class="bi bi-sticky"></i> Notes</h2>
    @forelse($fiche['notes'] as $n)
        <div class="rp-ligne">
            @if($n->epinglee)<i class="bi bi-pin-angle-fill" style="color:#CC5500" aria-label="Épinglée"></i>@endif
            <div class="rp-ligne-texte">
                <div class="sgt-md">{!! \App\Support\Markdown::html($n->contenu) !!}</div>
                <div class="rp-meta">{{ $n->auteur?->nom_complet }} · {{ $n->created_at->timezone($fuseau)->format('d/m/Y H:i') }}@if($n->tache) · #{{ $n->tache->id }}@endif</div>
            </div>
            @if($estManager || $n->auteur_id === auth()->id())
                <form method="POST" action="{{ route('rapports.notes.destroy', $n) }}" onsubmit="return confirm('Supprimer cette note ?')">
                    @csrf @method('DELETE')
                    <button class="rp-btn discret" type="submit" aria-label="Supprimer la note"><i class="bi bi-trash"></i></button>
                </form>
            @endif
        </div>
    @empty
        <p class="rp-vide">Aucune note.</p>
    @endforelse

    @if($fiche['projet'])
    <form method="POST" action="{{ route('rapports.notes.store', $fiche['code']) }}" class="rp-form">
        @csrf
        <textarea name="contenu" maxlength="5000" required placeholder="Ajouter une note sur ce projet" aria-label="Note"></textarea>
        @if($estManager)<label class="rp-meta"><input type="checkbox" name="epinglee" value="1"> Épingler</label>@endif
        <button class="rp-btn" type="submit"><i class="bi bi-plus"></i> Ajouter</button>
    </form>
    @endif
</section>

<section class="rp-section" id="evolution">
    <h2><i class="bi bi-graph-up"></i> Évolution de l'avancement</h2>
    @if($fiche['evolution']->isEmpty())
        <p class="rp-vide">L'historique commence avec le premier relevé du soir.</p>
    @else
        <div class="rp-evolution" role="img" aria-label="Avancement sur les {{ $fiche['evolution']->count() }} derniers relevés">
            @foreach($fiche['evolution'] as $i)
                <div style="height:{{ max(2, $i->avancement) }}%" title="{{ $i->jour->format('d/m') }} : {{ $i->avancement }} %"></div>
            @endforeach
        </div>
        <div class="rp-meta" style="display:flex;justify-content:space-between;margin-top:.3rem">
            <span>{{ $fiche['evolution']->first()->jour->format('d/m/Y') }} : {{ $fiche['evolution']->first()->avancement }} %</span>
            <span>{{ $fiche['evolution']->last()->jour->format('d/m/Y') }} : {{ $fiche['evolution']->last()->avancement }} %</span>
        </div>
        @if($fiche['evolution']->last()->avancement != $s['avancement'])
            <p class="rp-meta" style="margin-top:.35rem"><i class="bi bi-info-circle" aria-hidden="true"></i>
                Chaque relevé et chaque rapport d'évolution donnent l'avancement au moment du rapport du soir ; le chiffre en tête de page ({{ $s['avancement'] }} %) est calculé en direct.</p>
        @endif
    @endif

    @if($fiche['syntheses']->count() > 1)
        <p class="rp-sous" style="margin-top:1rem">Rapports d'évolution précédents</p>
        @foreach($fiche['syntheses']->skip(1) as $syn)
            <details class="rp-revue">
                <summary>{{ $syn->titre }}</summary>
                <div class="rp-revue-corps sgt-md">{!! \App\Support\Markdown::html($syn->contenu) !!}</div>
            </details>
        @endforeach
    @endif

    @if($estManager && $fiche['rapports']->isNotEmpty())
        <p class="rp-sous" style="margin-top:1rem">Rapports des agents</p>
        @foreach($fiche['rapports'] as $ra)
            <details class="rp-revue">
                <summary><span class="rp-badge neutre">{{ $ra->type }}</span> {{ $ra->titre }} <span class="rp-meta">{{ $ra->created_at->timezone($fuseau)->format('d/m/Y H:i') }}</span></summary>
                <div class="rp-revue-corps sgt-md">{!! \App\Support\Markdown::html($ra->contenu) !!}</div>
            </details>
        @endforeach
    @endif
</section>
@endsection

@push('scripts')
<script>
// Ouvre toutes les sections repliées avant l'impression, puis rétablit l'état.
(function () {
    var ouvertes = [];
    window.addEventListener('beforeprint', function () {
        ouvertes = [];
        document.querySelectorAll('details').forEach(function (d) { if (!d.open) { ouvertes.push(d); d.open = true; } });
    });
    window.addEventListener('afterprint', function () { ouvertes.forEach(function (d) { d.open = false; }); });
    // Rapport d'évolution replié au-delà d'une douzaine de lignes, avec « Lire la suite ».
    document.querySelectorAll('[data-repli]').forEach(function (bloc) {
        var contenu = bloc.querySelector('.rp-repli-contenu');
        var bouton = bloc.querySelector('[data-repli-bouton]');
        bloc.classList.add('repliable');
        if (!contenu || contenu.scrollHeight <= contenu.clientHeight + 8) { bloc.classList.remove('repliable'); return; }
        bouton.hidden = false;
        bouton.addEventListener('click', function () {
            var ouvert = bloc.classList.toggle('ouvert');
            bouton.textContent = ouvert ? 'Réduire' : 'Lire la suite';
        });
    });
    window.addEventListener('beforeprint', function () {
        document.querySelectorAll('[data-repli]').forEach(function (b) { b.classList.add('ouvert'); });
    });
})();
</script>
@endpush
