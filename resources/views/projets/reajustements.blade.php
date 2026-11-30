@extends('layouts.app')
@section('title', 'Réajustements — ' . $projetModele->libelle)
@include('projets._styles')

@php
    $estManager = auth()->user()->isManager();
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $icones = ['ajout' => 'bi-plus-circle', 'modification' => 'bi-pencil', 'report' => 'bi-calendar-x', 'retrait' => 'bi-dash-circle'];
    $c = $synthese['compte'];
@endphp

@section('content')
@include('projets._entete')

<div class="pj-carte">
    <nav class="pj-puces" aria-label="Filtrer les réajustements">
        <a href="{{ route('projets.reajustements', $projetModele) }}" class="{{ $statut ? '' : 'actif' }}">Tous</a>
        <a href="{{ route('projets.reajustements', [$projetModele, 'statut' => 'propose']) }}" class="{{ $statut === 'propose' ? 'actif' : '' }}">{{ $c['propose'] ?? 0 }} à décider</a>
        <a href="{{ route('projets.reajustements', [$projetModele, 'statut' => 'accepte']) }}" class="{{ $statut === 'accepte' ? 'actif' : '' }}">{{ $c['accepte'] ?? 0 }} accepté{{ ($c['accepte'] ?? 0) > 1 ? 's' : '' }}</a>
        <a href="{{ route('projets.reajustements', [$projetModele, 'statut' => 'integre']) }}" class="{{ $statut === 'integre' ? 'actif' : '' }}">{{ $c['integre'] ?? 0 }} intégré{{ ($c['integre'] ?? 0) > 1 ? 's' : '' }}</a>
        <a href="{{ route('projets.reajustements', [$projetModele, 'statut' => 'refuse']) }}" class="{{ $statut === 'refuse' ? 'actif' : '' }}">{{ $c['refuse'] ?? 0 }} refusé{{ ($c['refuse'] ?? 0) > 1 ? 's' : '' }}</a>
    </nav>
    <p class="pj-ligne" style="margin:.6rem 0 0">
        Impact cumulé accepté :
        <strong class="{{ $synthese['delai'] > 0 ? 'pj-hausse' : ($synthese['delai'] < 0 ? 'pj-baisse' : '') }}">{{ $synthese['delai'] > 0 ? '+' : '' }}{{ $synthese['delai'] }} j</strong>
        @if($estManager)· <strong class="{{ $synthese['budget'] > 0 ? 'pj-hausse' : ($synthese['budget'] < 0 ? 'pj-baisse' : '') }}">{{ $synthese['budget'] > 0 ? '+' : '' }}{{ $fmt($synthese['budget']) }} FCFA</strong>@endif
    </p>
</div>

@if($peutProposer)
<details class="pj-carte" @if($errors->hasAny(['type', 'titre', 'motif'])) open @endif>
    <summary style="cursor:pointer;font-weight:700"><i class="bi bi-plus-circle"></i> Proposer un réajustement</summary>
    <form method="POST" action="{{ route('projets.reajustements.store', $projetModele) }}" class="pj-form" style="margin-top:.8rem">
        @csrf
        <div><label for="type">Type *</label>
            <select id="type" name="type" required>
                @foreach(config('projets.types_reajustement') as $v => $l)<option value="{{ $v }}" @selected(old('type') === $v)>{{ $l }}</option>@endforeach
            </select></div>
        <div><label for="sprint_id">Sprint visé</label>
            <select id="sprint_id" name="sprint_id">
                <option value="">— Aucun —</option>
                @foreach($sprintsOuverts as $s)<option value="{{ $s->id }}">S{{ $s->numero }} · {{ $s->titre }}</option>@endforeach
            </select></div>
        <div class="plein"><label for="titre">Titre *</label><input id="titre" name="titre" required maxlength="255" value="{{ old('titre') }}">
            @error('titre')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
        <div class="plein"><label for="motif">Motif *</label><textarea id="motif" name="motif" rows="3" required maxlength="5000">{{ old('motif') }}</textarea>
            @error('motif')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
        <div class="plein"><label for="perimetre">Périmètre concerné</label><textarea id="perimetre" name="perimetre" rows="2" maxlength="5000">{{ old('perimetre') }}</textarea></div>
        <div><label for="impact_delai_jours">Impact délai (jours, + ou -)</label><input type="number" id="impact_delai_jours" name="impact_delai_jours" min="-365" max="365" inputmode="numeric" value="{{ old('impact_delai_jours') }}"></div>
        @if($estManager)
        <div><label for="impact_budget_fcfa">Impact budget (FCFA, + ou -)</label><input type="number" id="impact_budget_fcfa" name="impact_budget_fcfa" step="1" inputmode="numeric" value="{{ old('impact_budget_fcfa') }}"></div>
        @endif
        <div class="plein"><button type="submit" class="pj-btn principal">Proposer un réajustement</button></div>
    </form>
</details>
@endif

@forelse($liste as $r)
    <article class="pj-carte" id="{{ $r->reference }}">
        <div class="pj-ligne" style="justify-content:space-between">
            <span class="pj-ligne">
                <span class="pj-mono">{{ $r->reference }}</span>
                <span class="pj-pastille-type"><i class="bi {{ $icones[$r->type] ?? 'bi-circle' }}"></i> {{ $r->libelleType() }}</span>
            </span>
            @include('partials.pastille_etat', ['domaine' => 'reajustement', 'valeur' => $r->statut])
        </div>
        <h3 style="margin:.45rem 0 .25rem;overflow-wrap:anywhere">{{ $r->titre }}</h3>
        <p style="margin:0 0 .4rem;white-space:pre-line">{{ $r->motif }}</p>
        @if($r->perimetre)<p style="margin:0 0 .4rem;font-size:.86rem;white-space:pre-line"><strong>Périmètre :</strong> {{ $r->perimetre }}</p>@endif
        <div class="pj-ligne">
            @if($r->impact_delai_jours === null && ($r->impact_budget_fcfa === null || ! $estManager))
                <span>Aucun impact chiffré</span>
            @else
                @if($r->impact_delai_jours !== null)
                    <span class="{{ $r->impact_delai_jours > 0 ? 'pj-hausse' : 'pj-baisse' }}"><i class="bi {{ $r->impact_delai_jours > 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i> Délai {{ $r->impact_delai_jours > 0 ? '+' : '' }}{{ $r->impact_delai_jours }} j</span>
                @endif
                @if($estManager && $r->impact_budget_fcfa !== null)
                    <span class="{{ $r->impact_budget_fcfa > 0 ? 'pj-hausse' : 'pj-baisse' }}">Budget {{ $r->impact_budget_fcfa > 0 ? '+' : '' }}{{ $fmt($r->impact_budget_fcfa) }} FCFA</span>
                @endif
            @endif
            @if($r->sprint)<span>Sprint visé : S{{ $r->sprint->numero }}</span>@endif
            @if($r->taches_count)<span>{{ $r->taches_count }} tâche{{ $r->taches_count > 1 ? 's' : '' }} liée{{ $r->taches_count > 1 ? 's' : '' }}</span>@endif
        </div>
        <div class="pj-ligne" style="font-size:.82rem;margin-top:.3rem">
            <span>Proposé par {{ $r->proposePar?->nom_complet ?? '—' }} le {{ $r->created_at->timezone(config('projets.fuseau'))->format('d/m/Y') }}</span>
            @if($r->decidePar)
                <span>{{ $r->statut === 'refuse' ? 'Refusé' : 'Accepté' }} par {{ $r->decidePar->nom_complet }} le {{ $r->decide_le->timezone(config('projets.fuseau'))->format('d/m/Y') }}@if($estManager && $r->motif_decision) : {{ $r->motif_decision }}@endif</span>
            @endif
        </div>

        @if($estManager && $r->statut === 'propose')
            <form method="POST" action="{{ route('projets.reajustements.decider', [$projetModele, $r]) }}" class="pj-form" style="margin-top:.7rem">
                @csrf
                <div class="plein"><label for="motif-{{ $r->id }}">Motif de la décision (obligatoire pour un refus)</label>
                    <input id="motif-{{ $r->id }}" name="motif_decision" maxlength="2000"></div>
                @if(in_array($r->type, ['ajout', 'modification'], true))
                <div class="plein"><label style="display:flex;gap:.4rem;align-items:center"><input type="checkbox" name="creer_sprint" value="1" style="width:auto;min-height:auto"> Créer un sprint pour ce réajustement</label>
                    <input name="sprint_titre" maxlength="160" placeholder="Titre du sprint (si coché)"></div>
                @endif
                <div class="plein pj-actions">
                    <button name="decision" value="accepte" class="pj-btn principal" type="submit">Accepter</button>
                    <button name="decision" value="refuse" class="pj-btn" type="submit">Refuser</button>
                </div>
            </form>
        @elseif($r->statut === 'accepte' && $projetModele->statut !== 'clos')
            <div class="pj-actions" style="margin-top:.7rem">
                <a class="pj-btn" href="{{ route('taches.create', ['projet' => $projetModele->code, 'sprint' => $r->sprint_id, 'reajustement' => $r->id]) }}"><i class="bi bi-plus-lg"></i> Créer les tâches</a>
                @if($estManager)
                <form method="POST" action="{{ route('projets.reajustements.integrer', [$projetModele, $r]) }}">@csrf
                    <button class="pj-btn" type="submit"><i class="bi bi-check2-circle"></i> Marquer intégré</button></form>
                @endif
            </div>
        @endif
    </article>
@empty
    <p class="rp-vide"><i class="bi bi-arrow-repeat"></i> Aucun réajustement. Les ajouts et modifications en cours de projet apparaîtront ici.</p>
@endforelse
@endsection
