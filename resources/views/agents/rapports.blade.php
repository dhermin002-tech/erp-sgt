@extends('layouts.app')
@section('title', 'Rapports agents IA')

@push('styles')
<style>
/* ── Hero ─── */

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

/* ── Badges ─── */
.badge-type {
    display: inline-flex; align-items: center; gap: .3rem;
    padding: .22rem .65rem; border-radius: 20px; font-size: .72rem; font-weight: 700; white-space: nowrap;
}
.badge-type--session     { background: #EEF3FA; color: #0E2350; }
.badge-type--sprint      { background: #dbeafe; color: #1d4ed8; }
.badge-type--bug         { background: #fee2e2; color: #b91c1c; }
.badge-type--deploiement { background: #d1fae5; color: #065f46; }
.badge-type--audit       { background: #fef3c7; color: #92400e; }
.badge-type--quotidien   { background: #f1f5f9; color: #475569; }
.badge-type--synthese    { background: #FFF1E6; color: #9A3F00; }

.badge-statut-ia {
    display: inline-flex; align-items: center; gap: .25rem;
    padding: .18rem .55rem; border-radius: 20px; font-size: .72rem; font-weight: 600;
}
.badge-statut-ia--info    { background: #dbeafe; color: #1d4ed8; }
.badge-statut-ia--warning { background: #fef3c7; color: #92400e; }
.badge-statut-ia--erreur  { background: #fee2e2; color: #b91c1c; }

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

/* ── Rapport modal preview ─── */
.contenu-preview {
    max-width: 340px; overflow: hidden;
    white-space: nowrap; text-overflow: ellipsis;
    color: #64748b; font-size: .82rem;
}
.btn-voir {
    display: inline-flex; align-items: center; gap: .3rem;
    padding: .3rem .7rem; border-radius: 7px;
    background: #EEF3FA; color: #003366;
    border: 1px solid #EEF3FA; font-size: .8rem; font-weight: 600;
    text-decoration: none; transition: all .15s; cursor: pointer;
}
.btn-voir:hover { background: #EEF3FA; color: #0E2350; }

/* ── Modal ─── */
.modal-overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(0,0,0,.55); z-index: 1000;
    align-items: center; justify-content: center;
}
.modal-overlay.open { display: flex; }
.modal-box {
    background: #fff; border-radius: 16px; width: min(680px, 96vw);
    max-height: 85vh; display: flex; flex-direction: column;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
}
.modal-header {
    display: flex; align-items: flex-start; justify-content: space-between;
    padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9;
}
.modal-title { font-family:'Archivo',var(--font-display),sans-serif; font-size: 1rem; font-weight: 700; color: #1E293B; }
.modal-close {
    background: none; border: none; font-size: 1.3rem; cursor: pointer;
    color: #94a3b8; line-height: 1; transition: color .15s;
}
.modal-close:hover { color: #334155; }
.modal-body { padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1; }
.modal-body pre {
    white-space: pre-wrap; word-break: break-word;
    font-family: 'IBM Plex Mono', monospace; font-size: .82rem; line-height: 1.6;
    background: #f8fafc; padding: 1rem; border-radius: 10px;
    border: 1px solid #e2e8f0; color: #334155;
}
.modal-meta {
    display: flex; flex-wrap: wrap; gap: .5rem;
    margin-bottom: .75rem; font-size: .8rem; color: #64748b;
}
.modal-meta span { background: #f1f5f9; padding: .2rem .6rem; border-radius: 20px; }

/* ── Vide ─── */
.empty-state {
    text-align: center; padding: 3rem 1rem;
    color: #94a3b8; font-size: .9rem;
}
.empty-state .empty-icon { font-size: 2.5rem; display: block; margin-bottom: .75rem; }

.rapport-titre { font-weight:600; color:#1E293B; font-size:.86rem; line-height:1.4; max-width:420px;
    display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.rapport-projet { font-weight:600; font-size:.84rem; color:#1E293B; }
.niveau { display:inline-flex; margin-right:.3rem; }
.niveau-attention { color:#B45309; }
.niveau-erreur { color:#8B0000; }
.rp-sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
@media (max-width:640px) {
    .rapport-titre { max-width:none; -webkit-line-clamp:3; }
    .btn-voir { width:100%; justify-content:center; min-height:40px; }
    td[data-label=""] { justify-content:stretch !important; }
}
</style>
@endpush

@section('content')

<x-page-header titre="Rapports des agents" icone="bi-file-earmark-text" :ia="true"
    sous-titre="Rapports publiés par les agents IA dans le SGT : sessions, sprints, audits, déploiements et rapports d'évolution.">
    <x-slot:actions>
        <a href="{{ route('agents.sessions') }}" class="sgt-btn-ph secondaire"><i class="bi bi-play-circle" aria-hidden="true"></i> Sessions des agents</a>
    </x-slot:actions>
</x-page-header>

{{-- Filtres ─────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('agents.rapports') }}" class="filters-bar">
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
        <label class="filter-label">Projet</label>
        <select name="projet" class="filter-select">
            <option value="">Tous les projets</option>
            @foreach($projets as $p)
            <option value="{{ $p }}" {{ request('projet') == $p ? 'selected' : '' }}>{{ $libellesProjets[\App\Models\Projet::cle($p)] ?? $p }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label">Type</label>
        <select name="type" class="filter-select">
            <option value="">Tous</option>
            @foreach(\App\Models\RapportAgent::LIBELLES_TYPE as $t => $libelleType)
            <option value="{{ $t }}" {{ request('type') == $t ? 'selected' : '' }}>{{ $libelleType }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label">Niveau</label>
        <select name="statut" class="filter-select">
            <option value="">Tous</option>
            <option value="info"    {{ request('statut') == 'info'    ? 'selected' : '' }}>Information</option>
            <option value="warning" {{ request('statut') == 'warning' ? 'selected' : '' }}>Attention</option>
            <option value="erreur"  {{ request('statut') == 'erreur'  ? 'selected' : '' }}>Erreur</option>
        </select>
    </div>
    <button type="submit" class="btn-filter"><i class="bi bi-funnel"></i> Filtrer</button>
    @if(request()->hasAny(['agent_id','projet','type','statut']))
    <a href="{{ route('agents.rapports') }}" style="align-self:flex-end;font-size:.8rem;color:#94a3b8;text-decoration:none;padding:.42rem .5rem">↺ Réinitialiser</a>
    @endif
</form>

{{-- Table ─────────────────────────────────────────────── --}}
<div class="table-wrapper">
    <div class="table-header">
        <div class="table-header-title">
            <span style="background:#EEF3FA;color:#003366;border-radius:8px;padding:.25rem .55rem;font-size:.85rem"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
            {{ $rapports->total() }} rapport(s)
        </div>
        <div style="font-size:.78rem;color:#64748B">{{ now()->isoFormat('D MMMM YYYY') }}</div>
    </div>

    @if($rapports->isEmpty())
    <div style="padding:1.25rem">
        <x-etat-vide titre="Aucun rapport" icone="bi-file-earmark-text"
            texte="Aucun rapport ne correspond à ces filtres. Les agents IA publient leurs rapports depuis leurs sessions de travail (outil publier_rapport)." />
    </div>
    @else
    <div class="table-responsive sgt-defile-x sgt-table-enveloppe">
        <table class="table-kt sgt-table-cartes">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Agent</th>
                    <th>Projet</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th><span class="rp-sr">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach($rapports as $rapport)
                <tr>
                    <td class="sgt-td-titre">
                        <div class="rapport-titre">
                            @if($rapport->statut === 'warning')<span class="niveau niveau-attention" title="Attention"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><span class="rp-sr">Attention :</span></span>
                            @elseif($rapport->statut === 'erreur')<span class="niveau niveau-erreur" title="Erreur"><i class="bi bi-x-octagon-fill" aria-hidden="true"></i><span class="rp-sr">Erreur :</span></span>@endif
                            {{ $rapport->titre }}
                        </div>
                    </td>
                    <td data-label="Agent">
                        @if($rapport->user)
                        <span class="agent-pill">
                            <span class="agent-dot" style="background:{{ $rapport->user->couleur_avatar }}">
                                {{ strtoupper(mb_substr($rapport->user->prenom ?: ($rapport->user->nom ?: ($rapport->user->agent_code ?? 'A')), 0, 1)) }}
                            </span>
                            <span>{{ $rapport->user->nom_complet ?: $rapport->user->agent_code }}</span>
                        </span>
                        @else
                        <span style="color:#64748B;font-size:.8rem">—</span>
                        @endif
                    </td>
                    <td data-label="Projet"><span class="rapport-projet">{{ $libellesProjets[\App\Models\Projet::cle($rapport->projet)] ?? $rapport->projet }}</span></td>
                    <td data-label="Type">
                        <span class="badge-type badge-type--{{ $rapport->type }}">{{ $rapport->libelleType() }}</span>
                    </td>
                    <td data-label="Date" style="color:#64748B;font-size:.8rem;white-space:nowrap">
                        {{ $rapport->created_at->timezone('Africa/Libreville')->format('d/m/Y H:i') }}
                    </td>
                    <td data-label="">
                        <button type="button" class="btn-voir" onclick="ouvrirRapport({{ $rapport->id }})">
                            <i class="bi bi-eye" aria-hidden="true"></i> Voir
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($rapports->hasPages())
    <div style="padding:1rem 1.25rem;border-top:1px solid #f1f5f9">
        {{ $rapports->links() }}
    </div>
    @endif
</div>

{{-- Modal lecture rapport ─────────────────────────────── --}}
<div class="modal-overlay" id="modalRapport" onclick="fermerModal(event)">
    <div class="modal-box">
        <div class="modal-header">
            <div>
                <div class="modal-title" id="modalTitre">—</div>
                <div class="modal-meta" id="modalMeta"></div>
            </div>
            <button class="modal-close" onclick="fermerModalDirect()">✕</button>
        </div>
        <div class="modal-body">
            <div id="modalContenu" class="sgt-md"></div>
        </div>
    </div>
</div>

{{-- Données rapports en JSON pour le modal ─────────────── --}}
@php
    // Préparé hors de @json() : le parseur Blade de @json() gère mal les
    // crochets [...] imbriqués dans une closure (erreur « Unclosed '[' »).
    $rapportsJson = $rapports->keyBy('id')->map(fn($r) => [
        'titre'   => $r->titre,
        'contenu' => \App\Support\Markdown::html($r->contenu),
        'type'    => $r->libelleType(),
        'statut'  => $r->statut,
        'projet'  => $libellesProjets[\App\Models\Projet::cle($r->projet)] ?? $r->projet,
        'agent'   => $r->user?->nom_complet ?: ($r->user?->agent_code ?? '—'),
        'date'    => optional($r->created_at)->timezone('Africa/Libreville')->format('d/m/Y H:i'),
        'meta'    => $r->meta,
    ]);
@endphp
<script>
const rapportsData = @json($rapportsJson);

function ouvrirRapport(id) {
    const r = rapportsData[id];
    if (!r) return;
    document.getElementById('modalTitre').textContent = r.titre;
    // contenu déjà rendu côté serveur sans HTML saisi (App\Support\Markdown) ; méta construite en texte.
    document.getElementById('modalContenu').innerHTML = r.contenu;
    const meta = document.getElementById('modalMeta');
    meta.replaceChildren();
    [['bi-cpu', r.agent], ['bi-folder2', r.projet], ['bi-tag', r.type], ['bi-clock', r.date]].forEach(([icone, texte]) => {
        const span = document.createElement('span');
        const i = document.createElement('i');
        i.className = 'bi ' + icone; i.setAttribute('aria-hidden', 'true');
        span.append(i, ' ' + (texte ?? '—'));
        meta.append(span);
    });
    document.getElementById('modalRapport').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fermerModalDirect() {
    document.getElementById('modalRapport').classList.remove('open');
    document.body.style.overflow = '';
}
function fermerModal(e) {
    if (e.target === document.getElementById('modalRapport')) fermerModalDirect();
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') fermerModalDirect(); });
</script>

@endsection
