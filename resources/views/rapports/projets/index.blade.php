@extends('layouts.app')
@section('title', 'Rapport par projet')
@include('rapports.projets._styles')

@section('content')
<div class="rp-header">
    <div>
        <h1><i class="bi bi-kanban"></i> Rapport par projet</h1>
        <p>{{ $portefeuille->count() }} projet(s) · avancement pondéré par la priorité des grands titres</p>
    </div>
    <a href="{{ route('rapports.index') }}" class="rp-lien"><i class="bi bi-list-task"></i> Rapport général des tâches</a>
</div>

@if($portefeuille->isEmpty())
    <p class="rp-vide">Aucun projet visible pour le moment.</p>
@else
<div class="rp-grille">
    @foreach($portefeuille as $p)
    @php
        $s = $p['stats'];
        $etat = ($p['nb_p0'] || $s['nb_en_retard']) ? 'ko' : (($p['points_ouverts'] || $s['nb_figees']) ? 'attention' : 'ok');
        $libelleEtat = ['ko' => $p['nb_p0'] ? 'Point bloquant' : 'En retard', 'attention' => 'À surveiller', 'ok' => 'Dans les temps'][$etat];
    @endphp
    <a class="rp-carte {{ $etat }}" href="{{ route('rapports.projets.show', $p['code']) }}">
        <span class="rp-etat {{ $etat }}">{{ $libelleEtat }}</span>
        <div class="rp-carte-titre">
            <h2>{{ $p['libelle'] }}</h2>
            <span class="rp-pct">{{ $s['avancement'] }} %</span>
        </div>
        <div class="rp-barre {{ $s['avancement'] >= 100 ? 'ok' : '' }}" role="progressbar"
             aria-valuenow="{{ $s['avancement'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avancement {{ $p['libelle'] }}">
            <span style="width:{{ $s['avancement'] }}%"></span>
        </div>
        <div class="rp-chiffres">
            <span><b>{{ $s['nb_terminees'] }}</b>/{{ $s['nb_taches'] }} terminés</span>
            @if($s['nb_en_retard'])<span class="rp-rouge"><b class="rp-rouge">{{ $s['nb_en_retard'] }}</b> en retard</span>@endif
            @if($s['nb_figees'])<span><b>{{ $s['nb_figees'] }}</b> sans activité &gt; {{ config('projets.jours_figee') }} j</span>@endif
        </div>
        <div class="rp-badges">
            @if($p['nb_p0'])<span class="rp-badge p0"><i class="bi bi-exclamation-octagon"></i> {{ $p['nb_p0'] }} P0</span>@endif
            @if($p['points_ouverts'])
                <span class="rp-badge attention">{{ $p['points_ouverts'] }} point(s) d'attention</span>
            @endif
            @if($p['derniere_revue'])
                <span class="rp-badge {{ $p['derniere_revue']->tonVerdict() }}" title="Dernière revue : {{ $p['derniere_revue']->doyen_code }}">
                    <i class="bi bi-award"></i> {{ $p['derniere_revue']->libelleVerdict() }}@if($p['derniere_revue']->score !== null) · {{ $p['derniere_revue']->score }}/100 @endif
                </span>
            @endif
        </div>
        <div class="rp-meta">
            Dernière activité : {{ $s['derniere_activite'] ? $s['derniere_activite']->timezone(config('projets.fuseau'))->format('d/m/Y') : '—' }}
        </div>
    </a>
    @endforeach
</div>
@endif
@endsection
