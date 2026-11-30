@extends('layouts.app')
@section('title', 'Évaluations — ' . $projetModele->libelle)
@include('projets._styles')

@php
    // Nom lisible du doyen, jamais le code technique (DESIGN-3011 G10).
    $nomDoyen = fn (string $code) => \Illuminate\Support\Str::of($code)->replace('-kt', '-KT')->explode('-')
        ->map(fn ($m) => $m === 'KT' ? 'KT' : ucfirst($m))->join('-');
    $cles = $groupes->keys()->sortBy(fn ($k) => $k === 0 ? PHP_INT_MAX : ($sprints[$k]->numero ?? PHP_INT_MAX - 1));
@endphp

@section('content')
@include('projets._entete')

@if($groupes->isEmpty())
    <p class="rp-vide"><i class="bi bi-award"></i> Aucune évaluation enregistrée pour ce projet.</p>
@endif

@foreach($cles as $cle)
    @php $sprint = $cle ? ($sprints[$cle] ?? null) : null; @endphp
    <h2 style="font-family:var(--font-display);font-size:1.05rem;margin:1.1rem 0 .6rem">{{ $sprint ? 'S' . $sprint->numero . ' · ' . $sprint->titre : 'Projet (hors sprint)' }}</h2>
    @foreach($groupes[$cle] as $r)
        <article class="pj-carte">
            <div class="pj-ligne" style="justify-content:space-between">
                <span class="pj-ligne">
                    <strong>{{ $nomDoyen($r->doyen_code) }}</strong>
                    <span>{{ ucfirst($r->domaine) }}</span>
                    <span>{{ $r->revue_le->timezone(config('projets.fuseau'))->format('d/m/Y H:i') }}</span>
                </span>
                <span class="pj-ligne">
                    @if($r->score !== null)<span class="pj-score" style="font-size:1.2rem">{{ $r->score }}/100</span>@endif
                    <span class="rp-badge {{ $r->tonVerdict() }}">{{ $r->libelleVerdict() }}</span>
                </span>
            </div>
            @if($r->tache)<p style="margin:.3rem 0 0;font-size:.85rem">Tâche : <a href="{{ route('taches.show', $r->tache_id) }}" class="rp-lien">#{{ $r->tache_id }} {{ $r->tache->titre }}</a></p>@endif
            @if($r->risques)<p style="margin:.4rem 0 0;white-space:pre-line"><strong>Risques :</strong> {{ $r->risques }}</p>@endif
            @if($r->corrections)<p style="margin:.4rem 0 0;white-space:pre-line"><strong>Corrections :</strong> {{ $r->corrections }}</p>@endif
            @if($r->contenu)<details style="margin-top:.4rem"><summary style="cursor:pointer">Lire le rapport</summary><pre class="rp-md">{{ $r->contenu }}</pre></details>@endif
            <form method="POST" action="{{ route('rapports.revues.decider', $r) }}" class="pj-ligne" style="margin-top:.6rem">
                @csrf @method('PATCH')
                <label for="decision-{{ $r->id }}">Décision du manager</label>
                <select id="decision-{{ $r->id }}" name="decision_manager" style="min-height:36px">
                    @foreach(\App\Models\RevueDoyen::LIBELLES_DECISION as $v => $l)
                        <option value="{{ $v }}" @selected(($r->decision_manager ?? 'en_attente') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <button type="submit" class="pj-btn">Enregistrer</button>
            </form>
        </article>
    @endforeach
@endforeach
@endsection
