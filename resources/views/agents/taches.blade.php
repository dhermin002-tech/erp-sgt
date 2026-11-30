@extends('layouts.app')
@section('title', 'Tâches des agents IA')

@php
$railVar = [
    'urgente' => 'var(--st-stop)',
    'haute'   => 'var(--st-wait)',
    'normale' => 'var(--st-progress)',
    'basse'   => 'var(--st-todo)',
];
$initiales = fn($r) => strtoupper(mb_substr($r->prenom ?? '', 0, 1) . mb_substr($r->nom ?? '', 0, 1));
@endphp

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>

/* KPIs */
.kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:.85rem; margin-bottom:1.35rem; }
.kpi-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:1rem 1.1rem; box-shadow:0 1px 4px rgba(0,0,0,.05); }
.kpi-val { font-family:'Archivo',var(--font-display),sans-serif; font-size:1.6rem; font-weight:700; color:#0E2350; line-height:1; }
.kpi-label { font-size:.74rem; color:#94a3b8; margin-top:.35rem; font-weight:600; }

.filters-bar { background:#fff; border-radius:12px; border:1px solid #e2e8f0; padding:.8rem 1.1rem; margin-bottom:1.25rem; display:flex; flex-wrap:wrap; gap:.65rem; align-items:flex-end; }
.filter-group { display:flex; flex-direction:column; gap:.2rem; }
.filter-label { font-size:.7rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.05em; }
.filter-select { padding:.4rem .75rem; border:1.5px solid #e2e8f0; border-radius:7px; font-size:.82rem; color:#334155; background:#f8fafc; outline:none; min-width:160px; }
.filter-select:focus { border-color:#003366; }
.btn-filter { padding:.45rem 1rem; background:#003366; color:#fff; border:none; border-radius:7px; font-size:.82rem; font-weight:600; cursor:pointer; }
.btn-filter:hover { background:#003366; }
.btn-reset { padding:.45rem 1rem; background:#f1f5f9; color:#475569; border:none; border-radius:7px; font-size:.82rem; font-weight:600; text-decoration:none; }

/* Groupe agent */
.agent-block { margin-bottom:1.5rem; }
.agent-block-header {
    display:flex; align-items:center; gap:.7rem;
    background:linear-gradient(135deg,#EEF3FA,#EEF3FA);
    border:1px solid #D6E0EE; border-radius:12px;
    padding:.7rem 1rem; margin-bottom:.6rem;
}
.agent-block-avatar { width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.05rem; flex-shrink:0; color:#fff; }
.agent-block-name { font-family:'Archivo',var(--font-display),sans-serif; font-weight:700; color:#0E2350; font-size:.95rem; }
.agent-block-code { display:inline-flex; align-items:center; gap:.3rem; background:#0E2350; color:#E2E8F0; font-size:.68rem; font-weight:700; padding:.18rem .55rem; border-radius:999px; border:1px solid #0E2350; }
.agent-block-count { margin-left:auto; font-size:.74rem; font-weight:700; background:#EEF3FA; color:#003366; padding:.25rem .65rem; border-radius:999px; }

.empty-state { text-align:center; padding:2.5rem; color:#94a3b8; background:#fff; border-radius:12px; border:1px solid #e2e8f0; }

/* Lignes compactes — remplace le _card lourd */
.task-list { display:flex; flex-direction:column; gap:0; }
.task-compact {
    display:flex; align-items:center; gap:.75rem;
    padding:.55rem .85rem;
    background:#fff;
    border-bottom:1px solid #F1F5F9;
    text-decoration:none; color:inherit;
    transition:background .12s;
}
.task-compact:first-child { border-radius:10px 10px 0 0; }
.task-compact:last-child  { border-bottom:none; border-radius:0 0 10px 10px; }
.task-compact:hover { background:#F8FAFC; }

.tc-rail { width:3px; height:32px; border-radius:999px; flex-shrink:0; background:var(--collab-color,#003366); }
.tc-body { flex:1; min-width:0; }
.tc-titre { font-size:.85rem; font-weight:600; color:#0F172A; line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.tc-meta  { font-size:.74rem; color:#64748B; margin-top:.15rem; }
.tc-badges { display:flex; align-items:center; gap:.35rem; flex-shrink:0; }

@media (max-width:480px) {
    .task-compact { flex-wrap:wrap; row-gap:.4rem; }
    .tc-body { flex:1 1 calc(100% - 20px); }
    .tc-badges { order:3; width:100%; padding-left:calc(3px + .75rem); }
    .agent-block-header { flex-wrap:wrap; row-gap:.35rem; }
    .agent-block-code { display:none; }
    .agent-block-name { flex:1; min-width:0; }
    .agent-block-count { margin-left:0; }
}
</style>
@endpush

@section('content')
<x-page-header titre="Tâches des agents IA" icone="bi-list-check" :ia="true">
    <x-slot:sous>{{ $kpis['total'] }} tâche{{ $kpis['total'] > 1 ? 's' : '' }} active{{ $kpis['total'] > 1 ? 's' : '' }} (non terminées) confiée{{ $kpis['total'] > 1 ? 's' : '' }} aux agents, groupées par agent exécutant. Les tâches terminées sont dans l'historique.</x-slot:sous>
    <x-slot:actions>
        <a href="{{ route('taches.archives') }}" class="sgt-btn-ph secondaire"><i class="bi bi-clock-history" aria-hidden="true"></i> Historique</a>
        <a href="{{ route('taches.index', ['createur' => 'agent_ia']) }}" class="sgt-btn-ph"><i class="bi bi-check2-square" aria-hidden="true"></i> Voir dans les tâches</a>
    </x-slot:actions>
</x-page-header>

{{-- KPIs --}}
<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-val">{{ $kpis['total'] }}</div><div class="kpi-label">Tâches actives</div></div>
    <div class="kpi-card"><div class="kpi-val">{{ $kpis['agents'] }}</div><div class="kpi-label">Agents mobilisés</div></div>
    <div class="kpi-card"><div class="kpi-val">{{ $kpis['en_cours'] }}</div><div class="kpi-label">Au statut « En cours »</div></div>
    <div class="kpi-card"><div class="kpi-val">{{ $kpis['terminees'] }}</div><div class="kpi-label">Terminées (30 derniers jours)</div></div>
</div>

{{-- Filtres --}}
<form method="GET" action="{{ route('agents.taches') }}" class="filters-bar">
    <div class="filter-group">
        <label class="filter-label">Agent</label>
        <select name="agent_id" class="filter-select">
            <option value="">Tous les agents</option>
            @foreach($agentsAvecTaches as $a)
            <option value="{{ $a->id }}" {{ request('agent_id') == $a->id ? 'selected' : '' }}>{{ $a->nom_complet }} ({{ $a->agent_code }})</option>
            @endforeach
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label">Statut</label>
        <select name="statut" class="filter-select">
            <option value="">Tous</option>
            @foreach(['nouveau'=>'Nouveau','en_cours'=>'En cours','en_attente'=>'En attente','en_arret'=>'En arrêt','termine'=>'Terminé'] as $val=>$lib)
            <option value="{{ $val }}" {{ request('statut') === $val ? 'selected' : '' }}>{{ $lib }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn-filter">Filtrer</button>
    @if(request()->hasAny(['agent_id','statut']))
    <a href="{{ route('agents.taches') }}" class="btn-reset">Réinitialiser</a>
    @endif
</form>

{{-- Liste groupée par agent créateur --}}
@if($taches->isEmpty())
<x-etat-vide titre="Aucune tâche confiée aux agents" icone="bi-cpu"
    texte="Les tâches dont un agent IA est responsable apparaîtront ici, groupées par agent." />
@else
@php
    // Groupé par agent RESPONSABLE (l'exécutant), trié par rang hiérarchique métier
    $parAgent = $taches
        ->sortBy(fn($t) => optional($t->responsables->firstWhere('type_compte','agent_ia'))->rangHierarchique() ?? 99)
        ->groupBy(fn($t) => optional($t->responsables->firstWhere('type_compte','agent_ia'))->id);
@endphp
@foreach($parAgent as $agentId => $groupe)
@php
    $agent = $groupe->first()->responsables->firstWhere('type_compte','agent_ia');
    $couleur = $agent?->couleur_avatar ?? '#003366';
@endphp
<div class="agent-block">
    <div class="agent-block-header">
        <div class="agent-block-avatar" style="background:{{ $couleur }}"><i class="bi bi-cpu" aria-hidden="true"></i></div>
        <span class="agent-block-name">{{ $agent?->nom_complet ?? 'Agent IA' }}</span>
        <span class="agent-block-code"><i class="bi bi-cpu"></i> {{ $agent?->agent_code }}</span>
        <span class="agent-block-count">{{ $groupe->count() }} tâche{{ $groupe->count() > 1 ? 's' : '' }} à exécuter</span>
    </div>
    <div class="task-list" style="--collab-color:{{ $couleur }}">
        @foreach($groupe->sortBy('statut') as $tache)
        @php
            $stDone = $tache->sousTaches->where('termine', true)->count();
            $stTotal = $tache->sousTaches->count();
        @endphp
        <a href="{{ route('taches.show', $tache) }}" class="task-compact">
            <div class="tc-rail"></div>
            <div class="tc-body">
                <div class="tc-titre">{{ $tache->titre }}</div>
                @php
                    $projetBrut = \App\Models\Projet::libelleDe($tache->projet, $tache->titre);
                    $meta = array_filter([
                        $tache->site?->nom,
                        $projetBrut ? ($libellesProjets[\App\Models\Projet::cle($projetBrut)] ?? $projetBrut) : null,
                        $stTotal > 0 ? "{$stDone}/{$stTotal} sous-tâches" : null,
                        $tache->date_echeance?->format('d/m/Y'),
                    ]);
                @endphp
                @if($meta)<div class="tc-meta">{{ implode(' · ', $meta) }}</div>@endif
            </div>
            <div class="tc-badges">
                @include('partials.badge_statut', ['statut' => $tache->statut])
                @include('partials.badge_priorite', ['priorite' => $tache->priorite])
            </div>
        </a>
        @endforeach
    </div>
</div>
@endforeach
@endif
@endsection
