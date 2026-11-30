@extends('layouts.app')
@section('title', 'Rapport par projet')
@include('rapports.projets._styles')

@section('content')
@php
    $etats = $portefeuille->map(function ($p) {
        $st = $p['stats'];
        return ($p['nb_p0'] || $st['nb_en_retard']) ? 'ko' : (($p['points_ouverts'] || $st['nb_figees']) ? 'attention' : 'ok');
    });
    $compte = $etats->countBy();
@endphp
<x-page-header titre="Rapport par projet" icone="bi-kanban"
    :sous-titre="$portefeuille->count() . ' projet' . ($portefeuille->count() > 1 ? 's' : '') . ' · les projets qui demandent une action sont en tête'">
    <x-slot:actions>
        <a href="{{ route('rapports.index') }}" class="sgt-btn-ph secondaire"><i class="bi bi-list-task" aria-hidden="true"></i> Rapport général</a>
    </x-slot:actions>
</x-page-header>

@if($portefeuille->isNotEmpty())
<div class="rp-synthese" role="group" aria-label="Filtrer les projets par état">
    <button type="button" class="rp-filtre actif" data-filtre="tous" aria-pressed="true">Tous <b>{{ $portefeuille->count() }}</b></button>
    <button type="button" class="rp-filtre ko" data-filtre="ko" aria-pressed="false"><i class="bi bi-exclamation-octagon" aria-hidden="true"></i> En retard ou bloqués <b>{{ $compte['ko'] ?? 0 }}</b></button>
    <button type="button" class="rp-filtre attention" data-filtre="attention" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i> À surveiller <b>{{ $compte['attention'] ?? 0 }}</b></button>
    <button type="button" class="rp-filtre ok" data-filtre="ok" aria-pressed="false"><i class="bi bi-check-circle" aria-hidden="true"></i> Dans les temps <b>{{ $compte['ok'] ?? 0 }}</b></button>
</div>
<p class="rp-explication"><i class="bi bi-info-circle" aria-hidden="true"></i>
    L'avancement d'un projet est la moyenne de ses grands titres (tâches), pondérée par leur priorité : une tâche urgente compte quatre fois plus qu'une tâche basse.
    Une tâche avec étapes avance au rythme de ses étapes cochées ; une tâche en arrêt n'est pas comptée.</p>
@endif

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
    <a class="rp-carte {{ $etat }}" data-etat="{{ $etat }}" href="{{ route('rapports.projets.show', $p['code']) }}">
        <span class="rp-etat {{ $etat }}">{{ $libelleEtat }}</span>
        <div class="rp-carte-titre">
            <h2>{{ $p['libelle'] }}</h2>
            <span class="rp-pct">{{ $s['avancement'] }} %</span>
        </div>
        <div class="rp-barre {{ ($s['avancement'] >= 100 || $etat === 'ok') ? 'ok' : '' }}" role="progressbar"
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
                <span class="rp-badge {{ $p['derniere_revue']->tonVerdict() }}" title="Dernière revue : {{ $p['derniere_revue']->libelleDoyen() }}">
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

@push('scripts')
<script>
(function () {
    var boutons = document.querySelectorAll('.rp-filtre');
    boutons.forEach(function (b) {
        b.addEventListener('click', function () {
            var f = b.dataset.filtre;
            boutons.forEach(function (x) { x.classList.toggle('actif', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            document.querySelectorAll('.rp-carte').forEach(function (c) { c.hidden = f !== 'tous' && c.dataset.etat !== f; });
        });
    });
})();
</script>
@endpush
