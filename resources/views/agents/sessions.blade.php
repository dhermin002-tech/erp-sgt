@extends('layouts.app')
@section('title', 'Sessions agents IA')

@push('styles')
<style>
/* ── Hero ─── */

/* ── Sessions actives ─── */
.actives-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: .85rem; margin-bottom: 1.35rem;
}
.session-active-card {
    background: #fff; border-radius: 14px;
    border: 2px solid #003366; padding: 1.1rem 1.2rem;
    box-shadow: 0 2px 12px rgba(0,51,102,.15);
    position: relative; overflow: hidden;
}
.session-active-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, #003366, #94A3B8);
}
.session-active-pulse {
    display: inline-flex; align-items: center; gap: .4rem;
    font-size: .72rem; font-weight: 700; color: #003366;
    background: #EEF3FA; padding: .2rem .6rem; border-radius: 20px; margin-bottom: .6rem;
}
.session-active-pulse::before {
    content: ''; width: 6px; height: 6px; border-radius: 50%;
    background: #003366; animation: pulse-agent 1.5s ease infinite;
    display: inline-block;
}
@keyframes pulse-agent {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: .4; transform: scale(1.3); }
}
.session-active-agent { font-family:'Archivo',var(--font-display),sans-serif; font-weight: 700; color: #1E293B; font-size: .95rem; }
.session-active-projet { font-size: .82rem; color: #003366; font-weight: 600; margin-top: .2rem; }
.session-active-contexte { font-size: .79rem; color: #64748b; margin-top: .3rem; line-height: 1.4; }
.session-active-time { font-size: .75rem; color: #94a3b8; margin-top: .5rem; }

/* ── Filtres ─── */
.filters-bar {
    background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;
    padding: .8rem 1.1rem; margin-bottom: 1.25rem;
    display: flex; flex-wrap: wrap; gap: .65rem; align-items: flex-end;
}
.filter-group { display: flex; flex-direction: column; gap: .2rem; }
.filter-label { font-size: .7rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }
.filter-select, .filter-input {
    padding: .4rem .75rem; border: 1.5px solid #e2e8f0; border-radius: 7px;
    font-size: .82rem; color: #334155; background: #f8fafc; outline: none; min-width: 140px;
}
.filter-select:focus, .filter-input:focus { border-color: #003366; }
.btn-filter {
    padding: .42rem 1rem; background: #003366; color: #fff; border: none;
    border-radius: 7px; font-size: .82rem; font-weight: 600; cursor: pointer;
    align-self: flex-end; transition: background .15s;
}
.btn-filter:hover { background: #003366; }

/* ── Table ─── */
.table-wrapper {
    background: #fff; border-radius: 16px; border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(0,0,0,.05); overflow: hidden;
}
.table-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 1rem 1.25rem; border-bottom: 1px solid #f1f5f9;
    flex-wrap: wrap; gap: .5rem;
}
.table-header-title {
    font-family:'Archivo',var(--font-display),sans-serif;
    font-size: .95rem; font-weight: 700; color: #1E293B;
    display: flex; align-items: center; gap: .5rem;
}
.table-kt { width: 100%; border-collapse: collapse; }
.table-kt th {
    padding: .75rem 1rem; text-align: left;
    font-size: .72rem; font-weight: 700; color: #94a3b8;
    text-transform: uppercase; letter-spacing: .06em;
    background: #fafafa; border-bottom: 1px solid #f1f5f9;
}
.table-kt td {
    padding: .85rem 1rem; font-size: .875rem; color: #334155;
    border-bottom: 1px solid #f8fafc; vertical-align: middle;
}
.table-kt tbody tr:hover { background: #EEF3FA; }
.table-kt tbody tr:last-child td { border-bottom: none; }

.badge-session-statut {
    display: inline-flex; align-items: center; gap: .3rem;
    padding: .2rem .6rem; border-radius: 20px; font-size: .72rem; font-weight: 600;
}
.badge-session-statut--en_cours    { background: var(--st-progress-bg); color: var(--st-progress); border: 1px solid transparent; }
.badge-session-statut--terminee    { background: #EEF3FA; color: #0E2350; border: 1px solid #D6E0EE; }
.badge-session-statut--interrompue { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

.agent-pill {
    display: inline-flex; align-items: center; gap: .4rem;
    background: #EEF3FA; border-radius: 20px;
    padding: .2rem .7rem .2rem .3rem; font-size: .8rem;
}
.agent-dot {
    width: 22px; height: 22px; border-radius: 50%;
    background: #003366; color: #fff; font-size: .65rem; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
}
.duree-chip {
    background: #f1f5f9; color: #475569; font-size: .78rem; font-weight: 600;
    padding: .18rem .55rem; border-radius: 20px; font-variant-numeric: tabular-nums; white-space: nowrap;
}
.empty-state {
    text-align: center; padding: 3rem 1rem;
    color: #94a3b8; font-size: .9rem;
}
.empty-state .empty-icon { font-size: 2.5rem; display: block; margin-bottom: .75rem; }

/* ── Section titre ─── */
.section-title-bar { display: flex; align-items: center; gap: .75rem; margin-bottom: .85rem; }
.section-title-bar-label {
    font-family:'Archivo',var(--font-display),sans-serif;
    font-size: .78rem; font-weight: 700; color: #003366;
    text-transform: uppercase; letter-spacing: .08em; white-space: nowrap;
}
.section-title-bar-line { flex: 1; height: 1px; background: #EEF3FA; }
</style>
@endpush

@section('content')

{{-- Hero ─────────────────────────────────────────────── --}}
<x-page-header titre="Sessions des agents" icone="bi-play-circle" :ia="true"
    sous-titre="Sessions de travail ouvertes et fermées par les agents IA : projet, durée et résultat.">
    <x-slot:actions>
        <a href="{{ route('agents.rapports') }}" class="sgt-btn-ph secondaire"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Rapports des agents</a>
    </x-slot:actions>
</x-page-header>

{{-- Sessions actives en temps réel ─────────────────────── --}}
@if($actives->isNotEmpty())
<div class="section-title-bar">
    <div class="section-title-bar-line"></div>
    <span class="section-title-bar-label"><i class="bi bi-broadcast" aria-hidden="true"></i> {{ $actives->count() }} session(s) active(s) en ce moment</span>
    <div class="section-title-bar-line"></div>
</div>
<div class="actives-grid" style="margin-bottom:1.5rem">
    @foreach($actives as $session)
    <div class="session-active-card">
        <div class="session-active-pulse">En cours</div>
        <div class="session-active-agent">
            <i class="bi bi-cpu" aria-hidden="true"></i> {{ $session->user?->agent_code ?? $session->user?->nom_complet ?? '—' }}
        </div>
        <div class="session-active-projet"><i class="bi bi-folder2" aria-hidden="true"></i> {{ $session->projet }}</div>
        @if($session->contexte)
        <div class="session-active-contexte">{{ $session->contexte }}</div>
        @endif
        <div class="session-active-time">
            Démarrée {{ $session->demarree_a?->diffForHumans() }}
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Filtres ─────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('agents.sessions') }}" class="filters-bar">
    <div class="filter-group">
        <label class="filter-label">Agent</label>
        <select name="agent_id" class="filter-select">
            <option value="">Tous les agents</option>
            @foreach($agents as $a)
            <option value="{{ $a->id }}" {{ request('agent_id') == $a->id ? 'selected' : '' }}>{{ $a->nom_complet }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label">Statut</label>
        <select name="statut" class="filter-select">
            <option value="">Tous</option>
            <option value="en_cours"    {{ request('statut') == 'en_cours'    ? 'selected' : '' }}>En cours</option>
            <option value="terminee"    {{ request('statut') == 'terminee'    ? 'selected' : '' }}>Terminée</option>
            <option value="interrompue" {{ request('statut') == 'interrompue' ? 'selected' : '' }}>Interrompue</option>
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label">Projet</label>
        <input type="text" name="projet" class="filter-input" placeholder="Nom du projet…" value="{{ request('projet') }}">
    </div>
    <button type="submit" class="btn-filter"><i class="bi bi-funnel"></i> Filtrer</button>
    @if(request()->hasAny(['agent_id','statut','projet']))
    <a href="{{ route('agents.sessions') }}" style="align-self:flex-end;font-size:.8rem;color:#94a3b8;text-decoration:none;padding:.42rem .5rem">↺ Réinitialiser</a>
    @endif
</form>

{{-- Table historique ─────────────────────────────────────── --}}
<div class="table-wrapper">
    <div class="table-header">
        <div class="table-header-title">
            <span style="background:#EEF3FA;color:#003366;border-radius:8px;padding:.25rem .55rem;font-size:.85rem"><i class="bi bi-lightning-charge" aria-hidden="true"></i></span>
            {{ $sessions->total() }} session(s)
        </div>
    </div>

    @if($sessions->isEmpty())
    <div style="padding:1.25rem">
        <x-etat-vide titre="Aucune session" icone="bi-plug"
            texte="Les agents ouvrent une session au début de leur travail (outil session_start) ; elle apparaît ici avec sa durée et son résultat." />
    </div>
    @else
    <div class="table-responsive sgt-defile-x sgt-table-enveloppe">
        <table class="table-kt sgt-table-cartes">
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Projet</th>
                    <th>Contexte</th>
                    <th>Démarrée</th>
                    <th>Durée</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sessions as $session)
                <tr>
                    <td data-label="Agent">
                        @if($session->user)
                        <span class="agent-pill">
                            <span class="agent-dot" style="background:{{ $session->user->couleur_avatar }}">
                                {{ strtoupper(mb_substr($session->user->prenom ?: ($session->user->nom ?: ($session->user->agent_code ?? 'A')), 0, 1)) }}
                            </span>
                            <span>{{ $session->user->nom_complet ?: $session->user->agent_code }}</span>
                        </span>
                        @else <span style="color:#94a3b8">—</span>
                        @endif
                    </td>
                    <td data-label="Projet">
                        <span style="font-weight:600;color:#1E293B;font-size:.85rem">{{ $session->projet }}</span>
                    </td>
                    <td data-label="Contexte">
                        <span style="color:#64748b;font-size:.82rem;max-width:220px;display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis">
                            {{ $session->contexte ?? '—' }}
                        </span>
                    </td>
                    <td data-label="Démarrée" style="font-size:.8rem;color:#64748B;white-space:nowrap">
                        {{ $session->demarree_a?->timezone('Africa/Libreville')->format('d/m/Y H:i') }}
                    </td>
                    <td data-label="Durée">
                        @if($session->statut === 'en_cours')
                        <span class="duree-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> en cours</span>
                        @else
                        <span class="duree-chip">{{ $session->duree ?? '—' }}</span>
                        @endif
                    </td>
                    <td data-label="Statut">
                        <span class="badge-session-statut badge-session-statut--{{ $session->statut }}">
                            @if($session->statut === 'en_cours') <i class="bi bi-circle-fill" style="color:#15885A" aria-hidden="true"></i>
                            @elseif($session->statut === 'terminee') <i class="bi bi-check-circle-fill" style="color:#15885A" aria-hidden="true"></i>
                            @else <i class="bi bi-exclamation-triangle-fill" style="color:#B45309" aria-hidden="true"></i>
                            @endif
                            {{ match($session->statut) {
                                'en_cours'    => 'En cours',
                                'terminee'    => 'Terminée',
                                'interrompue' => 'Interrompue',
                                default       => $session->statut,
                            } }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($sessions->hasPages())
    <div style="padding:1rem 1.25rem;border-top:1px solid #f1f5f9">
        {{ $sessions->links() }}
    </div>
    @endif
</div>

@endsection
