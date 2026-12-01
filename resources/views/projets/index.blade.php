@extends('layouts.app')
@section('title', 'Projets')
@include('projets._styles')

@php $estManager = auth()->user()->isManager(); @endphp

@section('content')
<div class="rp-header">
    <div>
        <h1><i class="bi bi-kanban"></i> Projets</h1>
        <p>{{ $comptes['actifs'] }} projet{{ $comptes['actifs'] > 1 ? 's' : '' }} actif{{ $comptes['actifs'] > 1 ? 's' : '' }} · avancement pondéré par la priorité des grands titres</p>
    </div>
    @if($estManager)
    <div class="pj-actions">
        @if($aReclasser)<a href="{{ route('projets.reclasser') }}" class="pj-btn">Reclasser les tâches ({{ $aReclasser }})</a>@endif
        <a href="{{ route('projets.create') }}" class="pj-btn principal"><i class="bi bi-plus-lg"></i> Nouveau projet</a>
    </div>
    @endif
</div>

@if($estManager && $aReclasser)
<div class="pj-bandeau">
    <span><i class="bi bi-exclamation-triangle"></i> {{ $aReclasser }} tâche{{ $aReclasser > 1 ? 's ne sont' : ' n’est' }} rattachée{{ $aReclasser > 1 ? 's' : '' }} à aucun projet.</span>
    <a href="{{ route('projets.reclasser') }}" class="pj-btn">Reclasser</a>
</div>
@endif

<form method="GET" action="{{ route('projets.index') }}" class="pj-ligne" style="margin-bottom:1rem;justify-content:space-between">
    <nav class="pj-puces" aria-label="Filtrer les projets">
        @foreach(['actifs' => 'Actifs', 'livres' => 'Livrés', 'clos' => 'Clos', 'tous' => 'Tous'] as $cle => $texte)
            <a href="{{ route('projets.index', ['filtre' => $cle, 'q' => $recherche ?: null]) }}" class="{{ $filtre === $cle ? 'actif' : '' }}">{{ $texte }} <span>{{ $comptes[$cle] }}</span></a>
        @endforeach
    </nav>
    <input type="hidden" name="filtre" value="{{ $filtre }}">
    <input type="search" name="q" value="{{ $recherche }}" placeholder="Rechercher un projet ou un client" aria-label="Rechercher un projet ou un client"
           style="min-height:40px;border:1px solid var(--slate-300, #cbd5e1);border-radius:8px;padding:.35rem .7rem;flex:1 1 240px;max-width:360px">
</form>

@if($cartes->isEmpty())
    <p class="rp-vide">
        @if($comptes['tous'] === 0) Aucun projet actif pour le moment. @else Aucun projet ne correspond à ce filtre. @endif
        @if($estManager && $comptes['tous'] === 0) <a href="{{ route('projets.create') }}" class="rp-lien">Nouveau projet</a> @endif
    </p>
@else
<div class="rp-grille">
    @foreach($cartes as $c)
    @php
        $p = $c['projet']; $s = $c['stats']; $sc = $c['sprint_courant'];
        [$jetonSante, $texteSante] = config("etats.sante.{$c['sante']}");
        if ($c['sante'] === 'ko' && $c['nb_p0']) $texteSante = 'Point bloquant';
        $jours = $p->date_cible ? (int) today()->diffInDays($p->date_cible, false) : null;
    @endphp
    <a class="rp-carte {{ $c['sante'] }}" href="{{ route('projets.show', $p) }}" style="border-left:4px solid var(--st-{{ $jetonSante }})">
        <div class="pj-ligne" style="justify-content:space-between">
            <span class="kt-status" data-st="{{ $jetonSante }}" style="text-transform:uppercase;font-size:.7rem"><span class="dot"></span>{{ $texteSante }}</span>
            @include('partials.pastille_etat', ['domaine' => 'projet', 'valeur' => $p->statut])
        </div>
        <div class="rp-carte-titre">
            <h2 style="overflow-wrap:anywhere">{{ $p->libelle }}</h2>
            <span class="rp-pct">{{ $s['avancement'] }} %</span>
        </div>
        @if($p->client)<div class="rp-meta" style="margin-top:-.3rem">{{ $p->client }}</div>@endif
        <div class="rp-barre {{ ($s['avancement'] >= 100 || $c['sante'] === 'ok') ? 'ok' : '' }}" role="progressbar" aria-valuenow="{{ $s['avancement'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avancement {{ $p->libelle }}">
            <span style="width:{{ $s['avancement'] }}%"></span>
        </div>
        <div class="rp-chiffres">
            @if($sc)<span>Sprint {{ $sc->numero }}/{{ $p->sprints_count }} · {{ \Illuminate\Support\Str::limit($sc->titre, 32) }}@if($sc->date_fin_prevue) · fin le {{ $sc->date_fin_prevue->format('d/m') }}@endif</span>
            @else<span>Aucun sprint en cours</span>@endif
        </div>
        <div class="rp-chiffres">
            <span><b>{{ $s['nb_terminees'] }}</b>/{{ $s['nb_taches'] }} terminées</span>
            @if($s['nb_en_retard'])<span class="rp-rouge"><b class="rp-rouge">{{ $s['nb_en_retard'] }}</b> en retard</span>@endif
        </div>
        <div class="rp-badges">
            @if($c['nb_p0'])<span class="rp-badge p0"><i class="bi bi-exclamation-octagon"></i> {{ $c['nb_p0'] }} P0</span>@endif
            @if($p->raj_a_decider)<span class="kt-status" data-st="wait">{{ $p->raj_a_decider }} réajustement{{ $p->raj_a_decider > 1 ? 's' : '' }} à décider</span>@endif
            @if($c['derniere_revue'])
                <span class="rp-badge {{ $c['derniere_revue']->tonVerdict() }}"><i class="bi bi-award"></i> {{ $c['derniere_revue']->libelleVerdict() }}@if($c['derniere_revue']->score !== null) · {{ $c['derniere_revue']->score }}/100 @endif</span>
            @endif
        </div>
        <div class="rp-meta">
            @if($p->date_cible)
                @if($jours < 0 && ! in_array($p->statut, ['livre', 'clos'], true))<span class="rp-rouge">Échéance dépassée de {{ -$jours }} j</span>
                @else Échéance {{ $p->date_cible->format('d/m/Y') }}@if($jours >= 0 && ! in_array($p->statut, ['livre', 'clos'], true)) (dans {{ $jours }} j)@endif @endif
            @else Échéance non fixée @endif
            @if($p->chefProjet) · {{ $p->chefProjet->nom_complet }} @endif
        </div>
    </a>
    @endforeach
</div>
@endif
@endsection
