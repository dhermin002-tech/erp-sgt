{{-- PROJETS-001 : en-tête commun de la fiche projet + 5 onglets = 5 adresses (revue design §2.4). --}}
@php
    $p = $projetModele;
    $estManager = auth()->user()->isManager();
    $onglets = [
        'vue'           => ['projets.show', "Vue d'ensemble", null],
        'sprints'       => ['projets.sprints', 'Sprints', $compteurs['sprints']],
        'taches'        => ['projets.taches', 'Tâches', $compteurs['taches']],
        'reajustements' => ['projets.reajustements', 'Réajustements', $compteurs['reajustements']],
    ];
    if ($estManager) {
        $onglets['evaluations'] = ['projets.evaluations', 'Évaluations', $compteurs['evaluations']];
    }
@endphp
<div class="rp-header">
    <div style="min-width:0">
        <a href="{{ route('projets.index') }}" class="rp-lien"><i class="bi bi-arrow-left"></i> Tous les projets</a>
        <h1 style="margin-top:.3rem;overflow-wrap:anywhere">{{ $p->libelle }}</h1>
        <p class="pj-ident">
            @include('partials.pastille_etat', ['domaine' => 'projet', 'valeur' => $p->statut])
            @if($p->client) · Client : {{ $p->client }} @endif
            @if($p->chefProjet) · Chef de projet : {{ $p->chefProjet->nom_complet }} @endif
            @if($p->date_cible) · Échéance {{ $p->date_cible->format('d/m/Y') }} @endif
        </p>
    </div>
    <div class="pj-actions">
        @if($estManager && ! $p->technique)
            <a href="{{ route('projets.edit', $p) }}" class="pj-btn"><i class="bi bi-pencil"></i> Modifier le projet</a>
        @endif
        @if(! $p->technique && $p->statut !== 'clos')
            <a href="{{ route('taches.create', ['projet' => $p->code, 'sprint' => $sprintCourant?->id]) }}" class="pj-btn principal"><i class="bi bi-plus-lg"></i> Nouvelle tâche</a>
        @endif
    </div>
</div>

<nav class="pj-onglets" aria-label="Sections du projet">
    @foreach($onglets as $cle => [$route, $texte, $nb])
        <a href="{{ route($route, $p) }}" @if($onglet === $cle) aria-current="page" @endif>
            {{ $texte }}
            @if($cle === 'reajustements' && $compteurs['raj_a_decider'])
                <span class="pj-cpt wait" title="À décider">{{ $compteurs['raj_a_decider'] }}</span>
            @elseif($nb)
                <span class="pj-cpt">{{ $nb }}</span>
            @endif
        </a>
    @endforeach
</nav>
@push('scripts')
<script>document.querySelector('.pj-onglets [aria-current="page"]')?.scrollIntoView({inline:'center', block:'nearest'});</script>
@endpush
