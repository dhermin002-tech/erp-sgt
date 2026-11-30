@extends('layouts.app')
@section('title', $projet->exists ? 'Modifier le projet' : 'Nouveau projet')
@include('projets._styles')

@php $v = fn ($champ, $defaut = null) => old($champ, $projet->{$champ} instanceof \Carbon\CarbonInterface ? $projet->{$champ}->format('Y-m-d') : ($projet->{$champ} ?? $defaut)); @endphp

@section('content')
<div class="rp-header">
    <div>
        <a href="{{ $projet->exists ? route('projets.show', $projet) : route('projets.index') }}" class="rp-lien"><i class="bi bi-arrow-left"></i> {{ $projet->exists ? $projet->libelle : 'Tous les projets' }}</a>
        <h1 style="margin-top:.3rem">{{ $projet->exists ? 'Modifier le projet' : 'Nouveau projet' }}</h1>
    </div>
</div>

<form method="POST" action="{{ $projet->exists ? route('projets.update', $projet) : route('projets.store') }}" class="pj-carte pj-form">
    @csrf
    @if($projet->exists) @method('PUT') @endif
    <div><label for="libelle">Nom du projet *</label><input id="libelle" name="libelle" required maxlength="120" value="{{ $v('libelle') }}">
        @error('libelle')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
    <div><label for="code">Code *</label>
        <input id="code" name="code" required maxlength="40" value="{{ $v('code') }}" placeholder="Ex. SGT, CCPE" @if($projet->exists && $projet->taches()->exists()) readonly @endif>
        <small style="color:var(--slate-500)">Lettres et chiffres, en majuscules. Figé dès qu'une tâche est rattachée.</small>
        @error('code')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
    <div><label for="client">Client</label><input id="client" name="client" maxlength="120" value="{{ $v('client') }}"></div>
    <div><label for="chef_projet_id">Chef de projet</label>
        <select id="chef_projet_id" name="chef_projet_id">
            <option value="">— Aucun —</option>
            @foreach($chefs as $u)<option value="{{ $u->id }}" @selected((int) $v('chef_projet_id') === $u->id)>{{ $u->nom_complet }}</option>@endforeach
        </select></div>
    <div class="plein"><label for="objectif">Objectif</label><textarea id="objectif" name="objectif" rows="3" maxlength="5000">{{ $v('objectif') }}</textarea></div>
    <div><label for="statut">Statut *</label>
        <select id="statut" name="statut" required>
            @foreach(config('projets.statuts') as $cle => $texte)<option value="{{ $cle }}" @selected($v('statut', 'cadrage') === $cle)>{{ $texte }}</option>@endforeach
        </select>
        @error('statut')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
    <div><label for="mode_gouvernance">Mode de gouvernance</label>
        <select id="mode_gouvernance" name="mode_gouvernance">
            <option value="">— Non défini —</option>
            <option value="A" @selected($v('mode_gouvernance') === 'A')>A — Complet</option>
            <option value="B" @selected($v('mode_gouvernance') === 'B')>B — Allégé</option>
        </select></div>
    <div><label for="date_debut">Date de début</label><input type="date" id="date_debut" name="date_debut" value="{{ $v('date_debut') }}"></div>
    <div><label for="date_cible">Date cible</label><input type="date" id="date_cible" name="date_cible" value="{{ $v('date_cible') }}">
        @error('date_cible')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
    <div><label for="budget_fcfa">Budget (FCFA)</label><input type="number" id="budget_fcfa" name="budget_fcfa" min="0" step="1" inputmode="numeric" value="{{ $v('budget_fcfa') }}"></div>
    <div><label for="depot_git">Dépôt Git (https)</label><input type="url" id="depot_git" name="depot_git" maxlength="255" value="{{ $v('depot_git') }}">
        @error('depot_git')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
    <div class="plein"><label for="url_production">Adresse de production (https)</label><input type="url" id="url_production" name="url_production" maxlength="255" value="{{ $v('url_production') }}">
        @error('url_production')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
    <div class="plein pj-actions">
        <button type="submit" class="pj-btn principal">Enregistrer</button>
        <a href="{{ $projet->exists ? route('projets.show', $projet) : route('projets.index') }}" class="pj-btn">Annuler</a>
    </div>
</form>

@if($projet->exists)
<details class="pj-carte">
    <summary style="cursor:pointer;font-weight:700"><i class="bi bi-intersect"></i> Fusionner ce projet dans un autre (doublon)</summary>
    <p class="pj-raison">Les tâches, revues, points et notes passent au projet retenu ; « {{ $projet->libelle }} » devient un alias puis est archivé. Impossible si ce projet a déjà des sprints ou des réajustements.</p>
    <form method="POST" action="{{ route('projets.fusionner', $projet) }}" class="pj-form" onsubmit="return confirm('Fusionner {{ addslashes($projet->libelle) }} dans le projet choisi ? Cette action est journalisée.')">
        @csrf
        <div><label for="cible_id">Projet retenu *</label>
            <select id="cible_id" name="cible_id" required>
                <option value="">— Choisir —</option>
                @foreach(\App\Models\Projet::reels()->whereKeyNot($projet->id)->orderBy('libelle')->get(['id', 'libelle']) as $cible)
                    <option value="{{ $cible->id }}">{{ $cible->libelle }}</option>
                @endforeach
            </select>
            @error('cible')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
        <div><label for="motif-fusion">Motif *</label><input id="motif-fusion" name="motif" required maxlength="1000" placeholder="Ex. doublon de saisie"></div>
        <div class="plein"><button type="submit" class="pj-btn">Fusionner</button></div>
    </form>
</details>
@endif
@endsection
