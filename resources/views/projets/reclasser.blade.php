@extends('layouts.app')
@section('title', 'Reclasser les tâches')
@include('projets._styles')

@section('content')
<div class="rp-header">
    <div>
        <a href="{{ route('projets.index') }}" class="rp-lien"><i class="bi bi-arrow-left"></i> Tous les projets</a>
        <h1 style="margin-top:.3rem">Reclasser les tâches</h1>
        <p>{{ $total }} tâche{{ $total > 1 ? 's' : '' }} sans projet · la sélection vaut pour la page affichée</p>
    </div>
</div>

<form method="GET" class="pj-ligne" style="margin-bottom:.8rem">
    <input type="search" name="q" value="{{ $recherche }}" placeholder="Rechercher dans les titres" aria-label="Rechercher dans les titres"
           style="min-height:40px;border:1px solid var(--slate-300, #cbd5e1);border-radius:8px;padding:.35rem .7rem;flex:1 1 240px;max-width:360px">
    <button class="pj-btn" type="submit">Rechercher</button>
</form>

@if($taches->isEmpty())
    <p class="rp-vide"><i class="bi bi-check2-all"></i> Toutes les tâches sont rattachées à un projet.</p>
@else
<form method="POST" action="{{ route('projets.rattacher') }}" id="form-reclasser">
    @csrf
    @error('taches')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="pj-carte" style="padding:.4rem .8rem">
        @php $parSuggestion = $suggestions->filter()->groupBy(fn ($p) => $p->id); @endphp
        @if($parSuggestion->isNotEmpty())
        <div class="pj-ligne" style="padding:.5rem 0">
            <span>Tout sélectionner (suggestion) :</span>
            @foreach($parSuggestion as $id => $liste)
                <button type="button" class="pj-btn" data-suggestion="{{ $id }}">{{ $liste->first()->libelle }} ({{ $liste->count() }})</button>
            @endforeach
        </div>
        @endif
        @foreach($taches as $t)
            @php $sug = $suggestions[$t->id]; @endphp
            <label class="pj-ligne" style="padding:.55rem 0;border-top:1px solid var(--slate-100, #f1f5f9);cursor:pointer;flex-wrap:nowrap;align-items:flex-start">
                <input type="checkbox" name="taches[]" value="{{ $t->id }}" data-suggestion="{{ $sug?->id }}" style="width:22px;height:22px;margin:.1rem .2rem 0 0;flex-shrink:0">
                <span style="min-width:0;flex:1">
                    <strong style="color:var(--kt-navy, #031525);overflow-wrap:anywhere">#{{ $t->id }} · {{ $t->titre }}</strong>
                    <span class="pj-ligne" style="font-size:.8rem">
                        @if($sug)<span class="pj-pastille-type">Suggestion : {{ $sug->libelle }}</span>@endif
                        <span>Créée le {{ $t->created_at->timezone(config('projets.fuseau'))->format('d/m/Y') }}</span>
                        @include('partials.pastille_etat', ['domaine' => 'tache', 'valeur' => $t->statut])
                    </span>
                </span>
            </label>
        @endforeach
    </div>
    {{ $taches->links('pagination::bootstrap-4') }}

    <div class="pj-barre-collante">
        <strong id="compte-selection">0 tâche sélectionnée</strong>
        <label for="projet-cible" class="visually-hidden">Projet</label>
        <select id="projet-cible" name="projet_id" required>
            <option value="">Rattacher à… (projet)</option>
            @foreach($projets as $p)<option value="{{ $p->id }}">{{ $p->libelle }}</option>@endforeach
        </select>
        <label for="sprint-cible" class="visually-hidden">Sprint</label>
        <select id="sprint-cible" name="sprint_id">
            <option value="">Sprint (facultatif)</option>
            @foreach($sprints as $s)<option value="{{ $s->id }}" data-projet="{{ $s->projet_id }}" hidden disabled>S{{ $s->numero }} · {{ $s->titre }}</option>@endforeach
        </select>
        <button type="submit" class="pj-btn principal" id="btn-rattacher" disabled>Rattacher</button>
    </div>
</form>
@push('scripts')
<script>
(() => {
    const cases = [...document.querySelectorAll('#form-reclasser input[name="taches[]"]')];
    const compte = document.getElementById('compte-selection');
    const bouton = document.getElementById('btn-rattacher');
    const projet = document.getElementById('projet-cible');
    const sprint = document.getElementById('sprint-cible');
    const maj = () => {
        const n = cases.filter(c => c.checked).length;
        compte.textContent = n + (n > 1 ? ' tâches sélectionnées' : ' tâche sélectionnée');
        bouton.disabled = n === 0 || !projet.value;
    };
    cases.forEach(c => c.addEventListener('change', maj));
    document.querySelectorAll('button[data-suggestion]').forEach(b => b.addEventListener('click', () => {
        cases.forEach(c => { c.checked = c.dataset.suggestion === b.dataset.suggestion; });
        projet.value = b.dataset.suggestion; projet.dispatchEvent(new Event('change'));
    }));
    projet.addEventListener('change', () => {
        for (const o of sprint.options) { if (!o.dataset.projet) continue; const autre = o.dataset.projet !== projet.value; o.hidden = autre; o.disabled = autre; }
        sprint.value = ''; maj();
    });
})();
</script>
@endpush
@endif
@endsection
