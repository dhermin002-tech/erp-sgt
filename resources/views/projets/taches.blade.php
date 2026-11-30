@extends('layouts.app')
@section('title', 'Tâches — ' . $projetModele->libelle)
@include('projets._styles')

@section('content')
@include('projets._entete')

@if($groupes->isEmpty())
    <p class="rp-vide"><i class="bi bi-inbox"></i> Aucune tâche dans ce projet.</p>
@endif

@php
    // Sprints dans l'ordre, « Hors sprint » en dernier ; le sprint en cours est ouvert.
    $cles = $groupes->keys()->sortBy(fn ($k) => $k === 0 ? PHP_INT_MAX : ($sprints[$k]->numero ?? PHP_INT_MAX - 1));
@endphp
@foreach($cles as $cle)
    @php
        $taches = $groupes[$cle];
        $sprint = $cle ? ($sprints[$cle] ?? null) : null;
        $faites = $taches->where('statut', 'termine')->count();
        $ouvert = $sprint ? in_array($sprint->statut, ['en_cours', 'en_revue', 'bloque'], true) : $groupes->count() === 1;
    @endphp
    <details class="pj-carte" id="sprint-{{ $cle }}" @if($ouvert || $loop->first) open @endif>
        <summary style="cursor:pointer" class="pj-ligne">
            <h3 style="display:inline">{{ $sprint ? 'S' . $sprint->numero . ' · ' . $sprint->titre : 'Hors sprint' }}</h3>
            @if($sprint)@include('partials.pastille_etat', ['domaine' => 'sprint', 'valeur' => $sprint->statut])@endif
            <span>{{ $faites }}/{{ $taches->count() }}</span>
        </summary>
        <div style="margin-top:.6rem">
        @foreach($taches as $t)
            <div class="pj-ligne" style="padding:.55rem 0;border-top:1px solid var(--slate-100, #f1f5f9);justify-content:space-between">
                <span style="min-width:0;flex:1 1 280px">
                    <a href="{{ route('taches.show', $t) }}" style="font-weight:600;color:var(--kt-navy, #031525);text-decoration:none;overflow-wrap:anywhere">#{{ $t->id }} · {{ $t->titre }}</a>
                    <span class="pj-ligne" style="font-size:.8rem">
                        @if($t->reajustement)<span class="pj-pastille-type"><i class="bi bi-arrow-repeat"></i> {{ $t->reajustement->reference }}</span>
                        @elseif(! $t->sprint_id && $sprints->isNotEmpty())<span class="kt-status" data-st="wait" title="Ajoutée sans sprint ni réajustement : à régulariser">Hors plan</span>@endif
                        @if($t->date_echeance)<span class="{{ $t->estEnRetard() ? 'rp-rouge' : '' }}">Échéance {{ $t->date_echeance->format('d/m/Y') }}</span>@endif
                        <span>{{ $t->responsables->map->nom_complet->join(', ') }}</span>
                    </span>
                </span>
                @include('partials.pastille_etat', ['domaine' => 'tache', 'valeur' => $t->statut])
            </div>
        @endforeach
        @if($sprint && ! $sprint->estClos() && $projetModele->statut !== 'clos')
            <a href="{{ route('taches.create', ['projet' => $projetModele->code, 'sprint' => $sprint->id]) }}" class="pj-btn" style="margin-top:.5rem"><i class="bi bi-plus-lg"></i> Nouvelle tâche dans ce sprint</a>
        @endif
        </div>
    </details>
@endforeach
@endsection
