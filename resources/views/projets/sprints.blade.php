@extends('layouts.app')
@section('title', 'Sprints — ' . $projetModele->libelle)
@include('projets._styles')

@php
    $estManager = auth()->user()->isManager();
    $groupes = ['__propose' => 'Plan proposé par le project-agent — à valider', 'conception' => 'Plan de conception', 'reajustement' => 'Ajoutés par réajustement'];
@endphp

@section('content')
@include('projets._entete')

@if($estManager && ! $projetModele->technique && $projetModele->statut !== 'clos')
<details class="pj-carte" @if($sprints->isEmpty() || $errors->hasAny(['titre', 'date_fin_prevue'])) open @endif>
    <summary class="pj-summary"><i class="bi bi-plus-circle" aria-hidden="true"></i> Nouveau sprint</summary>
    <form method="POST" action="{{ route('projets.sprints.store', $projetModele) }}" class="pj-form" style="margin-top:.8rem">
        @csrf
        <div class="plein"><label for="titre">Titre du sprint *</label>
            <input id="titre" name="titre" required maxlength="160" value="{{ old('titre') }}" placeholder="Ex. Intégration API">
            @error('titre')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
        <div class="plein"><label for="objectif">Objectif</label>
            <textarea id="objectif" name="objectif" rows="2" maxlength="5000">{{ old('objectif') }}</textarea></div>
        <div><label for="date_debut_prevue">Début prévu</label><input type="date" id="date_debut_prevue" name="date_debut_prevue" value="{{ old('date_debut_prevue') }}"></div>
        <div><label for="date_fin_prevue">Fin prévue</label><input type="date" id="date_fin_prevue" name="date_fin_prevue" value="{{ old('date_fin_prevue') }}">
            @error('date_fin_prevue')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror</div>
        <div class="plein"><button class="pj-btn principal" type="submit">Planifier le sprint</button></div>
    </form>
</details>
@endif

@if($sprints->isEmpty())
    <x-etat-vide titre="Aucun sprint planifié" icone="bi-signpost-split"
        texte="Le plan de conception proposé par le project-agent apparaîtra ici, prêt à être accepté ou écarté." />
@endif

@foreach($groupes as $origine => $titreGroupe)
    @php $liste = $origine === '__propose' ? $sprints->where('statut', 'propose') : $sprints->where('origine', $origine)->where('statut', '!=', 'propose'); @endphp
    @continue($liste->isEmpty())
    <h2 style="font-family:var(--font-display);font-size:1.05rem;margin:1.2rem 0 .6rem">{{ $titreGroupe }}</h2>
    <div class="pj-frise">
    @foreach($liste as $s)
        @php
            $eval = $s->revues->first();
            $b = $bloquants[$s->id];
            $pct = $s->taches_count ? (int) round($s->taches_terminees_count / $s->taches_count * 100) : 0;
            $ecart = ($s->date_fin_prevue && ($s->date_fin_reelle ?? ($s->statut !== 'valide' && $s->date_fin_prevue->isPast() ? today() : null)))
                ? $s->date_fin_prevue->diffInDays($s->date_fin_reelle ?? today(), false) : null;
            $raisons = [];
            if ($b['non_terminees']->count()) $raisons[] = $b['non_terminees']->count() . ' tâche' . ($b['non_terminees']->count() > 1 ? 's' : '') . ' non terminée' . ($b['non_terminees']->count() > 1 ? 's' : '');
            if ($b['en_arret']->count()) $raisons[] = $b['en_arret']->count() . ' en arrêt';
        @endphp
        <article class="pj-carte" id="sprint-{{ $s->numero }}">
            <span class="pj-noeud" data-st="{{ config("etats.sprint.{$s->statut}.0", 'todo') }}"></span>
            <div class="pj-ligne" style="justify-content:space-between">
                <h3>S{{ $s->numero }} · {{ $s->titre }}</h3>
                <span class="pj-ligne">
                    @if($s->origine === 'reajustement' && $s->reajustement)
                        <span class="pj-pastille-type"><i class="bi bi-arrow-repeat"></i> {{ $s->reajustement->reference }}</span>
                    @endif
                    @include('partials.pastille_etat', ['domaine' => 'sprint', 'valeur' => $s->statut])
                </span>
            </div>
            @if($s->objectif)<p style="margin:.4rem 0;white-space:pre-line">{{ $s->objectif }}</p>@endif
            <div class="pj-ligne">
                @if($s->date_debut_prevue || $s->date_fin_prevue)
                <span>Prévu {{ $s->date_debut_prevue?->format('d/m') ?? '…' }} → {{ $s->date_fin_prevue?->format('d/m/Y') ?? '…' }}</span>
                @else
                <span class="rp-meta">Dates à planifier</span>
                @endif
                @if($s->date_debut_reelle)
                <span>Réel {{ $s->date_debut_reelle->format('d/m') }} → {{ $s->date_fin_reelle?->format('d/m/Y') ?? 'en cours' }}</span>
                @endif
                @if($ecart !== null && $ecart != 0)<span class="{{ $ecart > 0 ? 'pj-hausse' : 'pj-baisse' }}">{{ $ecart > 0 ? '+' : '' }}{{ $ecart }} j</span>@endif
            </div>
            <div class="rp-barre fin {{ $pct >= 100 ? 'ok' : '' }}" style="margin:.5rem 0 .3rem"><span style="width:{{ $pct }}%"></span></div>
            <div class="pj-ligne">
                <a class="rp-lien" href="{{ route('projets.taches', $projetModele) }}#sprint-{{ $s->id }}">{{ $s->taches_terminees_count }}/{{ $s->taches_count }} tâches</a>
                @if($s->validation_forcee)<span class="kt-status" data-st="wait"><i class="bi bi-exclamation-triangle"></i> Validation forcée</span>@endif
                @if($s->validePar)<span>Validé par {{ $s->validePar->nom_complet }} le {{ $s->valide_le->timezone(config('projets.fuseau'))->format('d/m/Y') }}</span>@endif
            </div>

            @if($estManager){{-- G2 C3 : évaluations réservées au manager (§8) --}}
            <div style="margin-top:.7rem;padding-top:.6rem;border-top:1px dashed var(--slate-200, #e2e8f0)">
                @if($eval)
                    <div class="pj-ligne">
                        @if($eval->score !== null)<span class="pj-score">{{ $eval->score }}/100</span>@endif
                        <span class="rp-badge {{ $eval->tonVerdict() }}">{{ $eval->libelleVerdict() }}</span>
                        <span>{{ $s->revues->count() }} évaluation{{ $s->revues->count() > 1 ? 's' : '' }}</span>
                    </div>
                @else
                    <span class="pj-raison">Pas encore évalué.</span>
                @endif
            </div>
            @endif

            @if($estManager && $s->estPropose())
            <div class="pj-actions" style="margin-top:.7rem">
                <form method="POST" action="{{ route('projets.sprints.accepter', [$projetModele, $s]) }}">@csrf
                    <button type="submit" class="pj-btn principal"><i class="bi bi-check2"></i> Accepter dans le plan</button></form>
                <form method="POST" action="{{ route('projets.sprints.ecarter', [$projetModele, $s]) }}" class="pj-ligne">@csrf
                    <input name="motif" maxlength="1000" placeholder="Motif (facultatif)" style="min-height:40px;border:1px solid var(--slate-300, #cbd5e1);border-radius:8px;padding:.35rem .6rem">
                    <button type="submit" class="pj-btn">Écarter</button></form>
            </div>
            @elseif($estManager && ! $s->estClos())
            <details style="margin-top:.7rem">
                <summary style="cursor:pointer;font-weight:600">Évaluer / valider le sprint</summary>
                <form method="POST" action="{{ route('projets.sprints.evaluer', [$projetModele, $s]) }}" class="pj-form" style="margin-top:.6rem">
                    @csrf
                    <div><label>Score /100 *</label><input type="number" name="score" min="0" max="100" required inputmode="numeric"></div>
                    <div><label>Verdict *</label>
                        <select name="verdict" required>
                            @foreach(\App\Models\RevueDoyen::LIBELLES_VERDICT as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                        </select></div>
                    <div class="plein"><label>Évaluateur</label><input name="evaluateur" maxlength="60" placeholder="qa-agent, le-doyen-kt, manager…"></div>
                    <div class="plein"><label>Commentaire</label><textarea name="commentaire" rows="2"></textarea></div>
                    <div class="plein">
                        <label style="display:flex;gap:.4rem;align-items:center;font-weight:600"><input type="checkbox" name="valider" value="1" style="width:auto;min-height:auto"> Valider le sprint après cette évaluation</label>
                        @if($raisons)
                            <p class="pj-raison">Validation bloquée : {{ implode(' · ', $raisons) }}. Terminez-les, reportez-les par un réajustement, ou forcez avec un motif.</p>
                            <label style="display:flex;gap:.4rem;align-items:center"><input type="checkbox" name="forcer" value="1" style="width:auto;min-height:auto"> Forcer la validation (journalisé)</label>
                            <input name="motif" maxlength="1000" placeholder="Motif du forçage">
                        @endif
                    </div>
                    <div class="plein"><button class="pj-btn principal" type="submit">Enregistrer</button></div>
                </form>
                <form method="POST" action="{{ route('projets.sprints.statut', [$projetModele, $s]) }}" class="pj-ligne" style="margin-top:.6rem">
                    @csrf
                    <label for="statut-{{ $s->id }}">Statut</label>
                    <select id="statut-{{ $s->id }}" name="statut" style="min-height:36px">
                        @foreach(['planifie', 'en_cours', 'en_revue', 'bloque'] as $st)
                            <option value="{{ $st }}" @selected($s->statut === $st)>{{ config("projets.statuts_sprint.$st") }}</option>
                        @endforeach
                    </select>
                    <button class="pj-btn" type="submit">Changer</button>
                </form>
            </details>
            @endif
        </article>
    @endforeach
    </div>
@endforeach
@endsection
